<?php

namespace App\Services;

use App\Models\Profile;
use Illuminate\Support\Collection;

class MatchService
{
    private const DEFAULT_WEIGHTS_PERCENT = [
        'interests' => 70.0,
        'mbti' => 20.0,
        'zodiac' => 10.0,
    ];

    private const MIN_REQUIRED_INTERESTS = 5;

    private const INTEREST_TAG_JACCARD_WEIGHT = 0.7;
    private const INTEREST_CATEGORY_JACCARD_WEIGHT = 0.3;

    /**
     * Calculate match score (0..100) without persisting it.
     *
     * @param  array<string, float|int>|null  $overrideWeights
     * @return array{
     *   final_score: int,
     *   interest_similarity: float,
     *   mbti_similarity: ?float,
     *   zodiac_similarity: ?float,
     *   used_weights: array{interests:float,mbti:float,zodiac:float},
     *   weights_input: array{interests:float,mbti:float,zodiac:float},
     *   skipped_factors: string[],
     *   explanation: string[]
     * }
     */
    public function calculateMatch(Profile $a, Profile $b, ?array $overrideWeights = null): array
    {
        $a->loadMissing(['interest_tags', 'mbti', 'horoscope.horoscope_sign']);
        $b->loadMissing(['interest_tags', 'mbti', 'horoscope.horoscope_sign']);

        $weightsInput = $this->getUserWeights($a, $overrideWeights);
        $weightsNormalized = $this->normalizeWeights($weightsInput);

        $interestBreakdown = $this->interestBreakdown($a, $b);
        $mbtiSimilarity = $this->calculateMbtiSimilarity($a, $b);
        $zodiacSimilarity = $this->calculateZodiacSimilarity($a, $b);

        $similarities = [
            'interests' => $interestBreakdown['interest_score'],
            'mbti' => $mbtiSimilarity,
            'zodiac' => $zodiacSimilarity,
        ];

        [$usedWeights, $skippedFactors] = $this->redistributeWeightsForMissingData($weightsNormalized, $similarities);
        $finalScore = $this->calculateFinalScore($similarities, $usedWeights);

        return [
            'final_score' => $finalScore,
            'interest_similarity' => $similarities['interests'],
            'mbti_similarity' => $similarities['mbti'],
            'zodiac_similarity' => $similarities['zodiac'],
            'used_weights' => $usedWeights,
            'weights_input' => $weightsNormalized,
            'skipped_factors' => $skippedFactors,
            'explanation' => $this->buildExplanation(
                $similarities,
                $weightsNormalized,
                $usedWeights,
                $skippedFactors,
                $interestBreakdown['notes']
            ),
        ];
    }

    public function calculateScore(Profile $a, Profile $b, ?array $overrideWeights = null): int
    {
        return $this->calculateMatch($a, $b, $overrideWeights)['final_score'];
    }

    /**
     * Resolve weights for user A.
     * Priority: method parameter -> profile fields -> config/default.
     *
     * @param  array<string, float|int>|null  $overrideWeights
     * @return array{interests:float,mbti:float,zodiac:float}
     */
    private function getUserWeights(Profile $a, ?array $overrideWeights = null): array
    {
        if ($overrideWeights !== null) {
            return $this->mapWeightKeys($overrideWeights);
        }

        $fromProfile = [
            'interests' => $a->match_weight_interests ?? null,
            'mbti' => $a->match_weight_mbti ?? null,
            'zodiac' => $a->match_weight_zodiac ?? null,
        ];

        $hasCustomProfileWeights = $fromProfile['interests'] !== null
            || $fromProfile['mbti'] !== null
            || $fromProfile['zodiac'] !== null;

        if ($hasCustomProfileWeights) {
            return $this->mapWeightKeys($fromProfile);
        }

        $fromConfig = (array) config('matching.weights', self::DEFAULT_WEIGHTS_PERCENT);
        return $this->mapWeightKeys($fromConfig);
    }

    /**
     * Accept aliases and ensure numeric range 0..100 before normalization.
     *
     * @param  array<string, mixed>  $rawWeights
     * @return array{interests:float,mbti:float,zodiac:float}
     */
    private function mapWeightKeys(array $rawWeights): array
    {
        return [
            'interests' => $this->clampWeightPercent($rawWeights['interests'] ?? $rawWeights['interest'] ?? self::DEFAULT_WEIGHTS_PERCENT['interests']),
            'mbti' => $this->clampWeightPercent($rawWeights['mbti'] ?? self::DEFAULT_WEIGHTS_PERCENT['mbti']),
            'zodiac' => $this->clampWeightPercent($rawWeights['zodiac'] ?? $rawWeights['horoscope'] ?? self::DEFAULT_WEIGHTS_PERCENT['zodiac']),
        ];
    }

    /**
     * Normalize weights to 0..1. If sum != 100, auto-normalize.
     *
     * @param  array{interests:float,mbti:float,zodiac:float}  $weights
     * @return array{interests:float,mbti:float,zodiac:float}
     */
    private function normalizeWeights(array $weights): array
    {
        $sum = array_sum($weights);

        if ($sum <= 0.0) {
            $weights = self::DEFAULT_WEIGHTS_PERCENT;
            $sum = array_sum($weights);
        }

        return [
            'interests' => $weights['interests'] / $sum,
            'mbti' => $weights['mbti'] / $sum,
            'zodiac' => $weights['zodiac'] / $sum,
        ];
    }

    /**
     * Missing MBTI/Zodiac are deactivated and remaining weights are redistributed.
     * Interests are mandatory for scoring and therefore never deactivated.
     *
     * @param  array{interests:float,mbti:float,zodiac:float}  $weights
     * @param  array{interests:float,mbti:?float,zodiac:?float}  $similarities
     * @return array{0: array{interests:float,mbti:float,zodiac:float}, 1: string[]}
     */
    private function redistributeWeightsForMissingData(array $weights, array $similarities): array
    {
        $adjusted = $weights;
        $skippedFactors = [];

        foreach (['mbti', 'zodiac'] as $optionalFactor) {
            if ($similarities[$optionalFactor] === null) {
                $adjusted[$optionalFactor] = 0.0;
                $skippedFactors[] = $optionalFactor;
            }
        }

        $activeSum = array_sum($adjusted);
        if ($activeSum <= 0.0) {
            return [
                ['interests' => 1.0, 'mbti' => 0.0, 'zodiac' => 0.0],
                $skippedFactors,
            ];
        }

        $normalized = [
            'interests' => $adjusted['interests'] / $activeSum,
            'mbti' => $adjusted['mbti'] / $activeSum,
            'zodiac' => $adjusted['zodiac'] / $activeSum,
        ];

        return [$normalized, $skippedFactors];
    }

    /**
     * Centralized interest comparison payload used by scoring and UI.
     *
     * @return array{
     *   interest_score:float,
     *   tag_jaccard:float,
     *   category_jaccard:float,
     *   completeness_factor:float,
     *   penalty_applied:bool,
     *   shared_tags:string[],
     *   only_mine_tags:string[],
     *   only_theirs_tags:string[],
     *   notes:string[]
     * }
     */
    public function interestBreakdown(Profile $a, Profile $b): array
    {
        $a->loadMissing('interest_tags');
        $b->loadMissing('interest_tags');

        $tagsA = $a->interest_tags instanceof Collection ? $a->interest_tags : collect();
        $tagsB = $b->interest_tags instanceof Collection ? $b->interest_tags : collect();

        $tagNamesA = $tagsA
            ->mapWithKeys(static fn ($tag): array => [(int) $tag->id => (string) ($tag->localized_name ?? $tag->name)])
            ->all();
        $tagNamesB = $tagsB
            ->mapWithKeys(static fn ($tag): array => [(int) $tag->id => (string) ($tag->localized_name ?? $tag->name)])
            ->all();
        $allTagNames = $tagNamesA + $tagNamesB;

        $tagIdsA = array_keys($tagNamesA);
        $tagIdsB = array_keys($tagNamesB);

        $sharedTags = collect(array_intersect($tagIdsA, $tagIdsB))
            ->map(static fn (int|string $id): ?string => $allTagNames[(int) $id] ?? null)
            ->filter()
            ->unique()
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
        $onlyMineTags = collect(array_diff($tagIdsA, $tagIdsB))
            ->map(static fn (int|string $id): ?string => $tagNamesA[(int) $id] ?? null)
            ->filter()
            ->unique()
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
        $onlyTheirsTags = collect(array_diff($tagIdsB, $tagIdsA))
            ->map(static fn (int|string $id): ?string => $tagNamesB[(int) $id] ?? null)
            ->filter()
            ->unique()
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();

        $categoryIdsA = $tagsA
            ->pluck('category_id')
            ->filter(static fn ($id): bool => $id !== null)
            ->map(static fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
        $categoryIdsB = $tagsB
            ->pluck('category_id')
            ->filter(static fn ($id): bool => $id !== null)
            ->map(static fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $tagJaccard = $this->jaccardSimilarity($tagIdsA, $tagIdsB);
        $categoryJaccard = $this->jaccardSimilarity($categoryIdsA, $categoryIdsB);
        $interestScore = (self::INTEREST_TAG_JACCARD_WEIGHT * $tagJaccard)
            + (self::INTEREST_CATEGORY_JACCARD_WEIGHT * $categoryJaccard);

        $countA = count($tagIdsA);
        $countB = count($tagIdsB);
        $completenessFactor = 1.0;
        $penaltyApplied = false;
        $notes = [];

        if ($countA === 0 || $countB === 0) {
            $notes[] = 'At least one profile has no interests; interest similarity set to 0.0.';
        }

        if ($countA < self::MIN_REQUIRED_INTERESTS || $countB < self::MIN_REQUIRED_INTERESTS) {
            $completenessFactor = $this->clamp01(min($countA, $countB) / self::MIN_REQUIRED_INTERESTS);
            $interestScore *= $completenessFactor;
            $penaltyApplied = true;
            $notes[] = sprintf(
                'Insufficient interests (required: %d). Applied completeness factor %.2f.',
                self::MIN_REQUIRED_INTERESTS,
                $completenessFactor
            );
        }

        return [
            'interest_score' => $this->clamp01($interestScore),
            'tag_jaccard' => $this->clamp01($tagJaccard),
            'category_jaccard' => $this->clamp01($categoryJaccard),
            'completeness_factor' => $this->clamp01($completenessFactor),
            'penalty_applied' => $penaltyApplied,
            'shared_tags' => $sharedTags,
            'only_mine_tags' => $onlyMineTags,
            'only_theirs_tags' => $onlyTheirsTags,
            'notes' => $notes,
        ];
    }

    /**
     * Jaccard similarity = |intersection| / |union| on unique scalar values.
     *
     * @param  array<int, int|string>  $valuesA
     * @param  array<int, int|string>  $valuesB
     */
    private function jaccardSimilarity(array $valuesA, array $valuesB): float
    {
        $setA = array_values(array_unique($valuesA));
        $setB = array_values(array_unique($valuesB));

        $unionCount = count(array_unique(array_merge($setA, $setB)));
        if ($unionCount === 0) {
            return 0.0;
        }

        $intersectionCount = count(array_intersect($setA, $setB));

        return $intersectionCount / $unionCount;
    }

    /**
     * Public surface for controllers that need only the interest score (0..1).
     */
    public function interestScore(Profile $a, Profile $b): float
    {
        return $this->interestBreakdown($a, $b)['interest_score'];
    }

    /**
     * Public surface for controllers that need only the MBTI score (0..1).
     */
    public function mbtiScore(Profile $a, Profile $b): ?float
    {
        $a->loadMissing('mbti');
        $b->loadMissing('mbti');
        return $this->calculateMbtiSimilarity($a, $b);
    }

    /**
     * MBTI compatibility via the Simplified Myers-Briggs Type Compatibility matrix.
     * Both directions are averaged so a "one-sided" relationship is reflected as a
     * middle-ground score rather than favouring one profile over the other.
     *
     * Score mapping:
     *   1.00 = Often Listed as an Ideal Match (blue)
     *   0.75 = It's Got a Good Chance (green)
     *   0.50 = One Sided Match (light green)
     *   0.25 = It Could Work, But Not Ideal (yellow)
     *   0.00 = Uh-Oh, Think This One Through (red)
     */
    private function calculateMbtiSimilarity(Profile $a, Profile $b): ?float
    {
        $typeA = strtoupper(trim((string) ($a->mbti?->type ?? '')));
        $typeB = strtoupper(trim((string) ($b->mbti?->type ?? '')));
        if (strlen($typeA) !== 4 || strlen($typeB) !== 4) {
            return null;
        }

        $matrix = $this->mbtiCompatibilityMatrix();
        $scoreAB = $matrix[$typeA][$typeB] ?? 0.5;
        $scoreBA = $matrix[$typeB][$typeA] ?? 0.5;

        return ($scoreAB + $scoreBA) / 2.0;
    }

    /**
     * Full 16×16 MBTI compatibility matrix based on the Simplified Myers-Briggs
     * Type Compatibility Chart. Rows = from-type, columns = to-type.
     *
     * @return array<string, array<string, float>>
     */
    private function mbtiCompatibilityMatrix(): array
    {
        return [
            //          INFP  ENFP  INFJ  ENFJ  INTJ  ENTJ  INTP  ENTP  ISFP  ESFP  ISTP  ESTP  ISFJ  ESFJ  ISTJ  ESTJ
            'INFP' => ['INFP' => 0.75, 'ENFP' => 0.50, 'INFJ' => 1.00, 'ENFJ' => 0.75, 'INTJ' => 0.75, 'ENTJ' => 0.50, 'INTP' => 1.00, 'ENTP' => 0.75, 'ISFP' => 0.25, 'ESFP' => 0.50, 'ISTP' => 0.50, 'ESTP' => 0.00, 'ISFJ' => 0.50, 'ESFJ' => 0.00, 'ISTJ' => 0.25, 'ESTJ' => 0.00],
            'ENFP' => ['INFP' => 0.50, 'ENFP' => 0.75, 'INFJ' => 0.75, 'ENFJ' => 0.50, 'INTJ' => 0.75, 'ENTJ' => 0.50, 'INTP' => 0.75, 'ENTP' => 1.00, 'ISFP' => 0.50, 'ESFP' => 0.25, 'ISTP' => 0.00, 'ESTP' => 0.50, 'ISFJ' => 0.25, 'ESFJ' => 0.25, 'ISTJ' => 0.00, 'ESTJ' => 0.00],
            'INFJ' => ['INFP' => 1.00, 'ENFP' => 0.75, 'INFJ' => 0.75, 'ENFJ' => 0.50, 'INTJ' => 0.50, 'ENTJ' => 0.75, 'INTP' => 0.75, 'ENTP' => 1.00, 'ISFP' => 0.50, 'ESFP' => 0.00, 'ISTP' => 0.25, 'ESTP' => 0.00, 'ISFJ' => 0.50, 'ESFJ' => 0.50, 'ISTJ' => 0.25, 'ESTJ' => 0.00],
            'ENFJ' => ['INFP' => 0.75, 'ENFP' => 0.50, 'INFJ' => 0.50, 'ENFJ' => 0.75, 'INTJ' => 0.50, 'ENTJ' => 0.00, 'INTP' => 0.75, 'ENTP' => 0.50, 'ISFP' => 1.00, 'ESFP' => 0.75, 'ISTP' => 0.50, 'ESTP' => 0.50, 'ISFJ' => 0.75, 'ESFJ' => 0.75, 'ISTJ' => 0.25, 'ESTJ' => 0.25],
            'INTJ' => ['INFP' => 0.75, 'ENFP' => 0.75, 'INFJ' => 0.50, 'ENFJ' => 0.50, 'INTJ' => 0.75, 'ENTJ' => 0.50, 'INTP' => 0.75, 'ENTP' => 1.00, 'ISFP' => 0.50, 'ESFP' => 0.00, 'ISTP' => 0.50, 'ESTP' => 0.00, 'ISFJ' => 0.25, 'ESFJ' => 0.00, 'ISTJ' => 0.25, 'ESTJ' => 0.25],
            'ENTJ' => ['INFP' => 0.50, 'ENFP' => 0.50, 'INFJ' => 0.75, 'ENFJ' => 0.00, 'INTJ' => 0.50, 'ENTJ' => 0.75, 'INTP' => 1.00, 'ENTP' => 0.75, 'ISFP' => 0.50, 'ESFP' => 0.50, 'ISTP' => 0.50, 'ESTP' => 0.50, 'ISFJ' => 0.25, 'ESFJ' => 0.25, 'ISTJ' => 0.50, 'ESTJ' => 0.75],
            'INTP' => ['INFP' => 1.00, 'ENFP' => 0.75, 'INFJ' => 0.75, 'ENFJ' => 0.75, 'INTJ' => 0.75, 'ENTJ' => 1.00, 'INTP' => 0.75, 'ENTP' => 0.50, 'ISFP' => 0.50, 'ESFP' => 0.00, 'ISTP' => 0.50, 'ESTP' => 0.00, 'ISFJ' => 0.25, 'ESFJ' => 0.00, 'ISTJ' => 0.25, 'ESTJ' => 0.25],
            'ENTP' => ['INFP' => 0.75, 'ENFP' => 1.00, 'INFJ' => 1.00, 'ENFJ' => 0.50, 'INTJ' => 1.00, 'ENTJ' => 0.75, 'INTP' => 0.50, 'ENTP' => 0.75, 'ISFP' => 0.50, 'ESFP' => 0.50, 'ISTP' => 0.50, 'ESTP' => 0.50, 'ISFJ' => 0.25, 'ESFJ' => 0.25, 'ISTJ' => 0.25, 'ESTJ' => 0.50],
            'ISFP' => ['INFP' => 0.25, 'ENFP' => 0.50, 'INFJ' => 0.50, 'ENFJ' => 1.00, 'INTJ' => 0.50, 'ENTJ' => 0.50, 'INTP' => 0.50, 'ENTP' => 0.50, 'ISFP' => 0.75, 'ESFP' => 0.50, 'ISTP' => 0.50, 'ESTP' => 0.50, 'ISFJ' => 0.75, 'ESFJ' => 0.75, 'ISTJ' => 1.00, 'ESTJ' => 0.75],
            'ESFP' => ['INFP' => 0.50, 'ENFP' => 0.25, 'INFJ' => 0.00, 'ENFJ' => 0.75, 'INTJ' => 0.00, 'ENTJ' => 0.50, 'INTP' => 0.00, 'ENTP' => 0.50, 'ISFP' => 0.50, 'ESFP' => 0.75, 'ISTP' => 0.50, 'ESTP' => 0.75, 'ISFJ' => 0.75, 'ESFJ' => 0.75, 'ISTJ' => 0.50, 'ESTJ' => 0.50],
            'ISTP' => ['INFP' => 0.50, 'ENFP' => 0.00, 'INFJ' => 0.25, 'ENFJ' => 0.50, 'INTJ' => 0.50, 'ENTJ' => 0.50, 'INTP' => 0.50, 'ENTP' => 0.50, 'ISFP' => 0.50, 'ESFP' => 0.50, 'ISTP' => 0.75, 'ESTP' => 0.75, 'ISFJ' => 0.50, 'ESFJ' => 0.50, 'ISTJ' => 0.75, 'ESTJ' => 0.75],
            'ESTP' => ['INFP' => 0.00, 'ENFP' => 0.50, 'INFJ' => 0.00, 'ENFJ' => 0.50, 'INTJ' => 0.00, 'ENTJ' => 0.50, 'INTP' => 0.00, 'ENTP' => 0.50, 'ISFP' => 0.50, 'ESFP' => 0.75, 'ISTP' => 0.75, 'ESTP' => 0.75, 'ISFJ' => 0.50, 'ESFJ' => 0.50, 'ISTJ' => 0.75, 'ESTJ' => 0.75],
            'ISFJ' => ['INFP' => 0.50, 'ENFP' => 0.25, 'INFJ' => 0.50, 'ENFJ' => 0.75, 'INTJ' => 0.25, 'ENTJ' => 0.25, 'INTP' => 0.25, 'ENTP' => 0.25, 'ISFP' => 0.75, 'ESFP' => 0.75, 'ISTP' => 0.50, 'ESTP' => 0.50, 'ISFJ' => 0.75, 'ESFJ' => 0.75, 'ISTJ' => 0.75, 'ESTJ' => 0.75],
            'ESFJ' => ['INFP' => 0.00, 'ENFP' => 0.25, 'INFJ' => 0.50, 'ENFJ' => 0.75, 'INTJ' => 0.00, 'ENTJ' => 0.25, 'INTP' => 0.00, 'ENTP' => 0.25, 'ISFP' => 0.75, 'ESFP' => 0.75, 'ISTP' => 0.50, 'ESTP' => 0.50, 'ISFJ' => 0.75, 'ESFJ' => 0.75, 'ISTJ' => 0.75, 'ESTJ' => 0.75],
            'ISTJ' => ['INFP' => 0.25, 'ENFP' => 0.00, 'INFJ' => 0.25, 'ENFJ' => 0.25, 'INTJ' => 0.25, 'ENTJ' => 0.50, 'INTP' => 0.25, 'ENTP' => 0.25, 'ISFP' => 1.00, 'ESFP' => 0.50, 'ISTP' => 0.75, 'ESTP' => 0.75, 'ISFJ' => 0.75, 'ESFJ' => 0.75, 'ISTJ' => 0.75, 'ESTJ' => 0.75],
            'ESTJ' => ['INFP' => 0.00, 'ENFP' => 0.00, 'INFJ' => 0.00, 'ENFJ' => 0.25, 'INTJ' => 0.25, 'ENTJ' => 0.75, 'INTP' => 0.25, 'ENTP' => 0.50, 'ISFP' => 0.75, 'ESFP' => 0.50, 'ISTP' => 0.75, 'ESTP' => 0.75, 'ISFJ' => 0.75, 'ESFJ' => 0.75, 'ISTJ' => 0.75, 'ESTJ' => 0.75],
        ];
    }

    /**
     * Zodiac similarity via compatibility matrix (fallback to element logic).
     */
    private function calculateZodiacSimilarity(Profile $a, Profile $b): ?float
    {
        $signA = $a->horoscope?->horoscope_sign?->name;
        $signB = $b->horoscope?->horoscope_sign?->name;
        if (!$signA || !$signB) {
            return null;
        }

        $matrix = $this->zodiacCompatibilityMatrix();
        if (isset($matrix[$signA][$signB])) {
            return $this->clamp01((float) $matrix[$signA][$signB]);
        }

        $element = [
            'Aries' => 'fire', 'Leo' => 'fire', 'Sagittarius' => 'fire',
            'Taurus' => 'earth', 'Virgo' => 'earth', 'Capricorn' => 'earth',
            'Gemini' => 'air', 'Libra' => 'air', 'Aquarius' => 'air',
            'Cancer' => 'water', 'Scorpio' => 'water', 'Pisces' => 'water',
        ];

        $aEl = $element[$signA] ?? null;
        $bEl = $element[$signB] ?? null;
        if (!$aEl || !$bEl) {
            return 0.5;
        }

        if ($aEl === $bEl) {
            return 0.7;
        }

        $complementary = ($aEl === 'fire' && $bEl === 'air')
            || ($aEl === 'air' && $bEl === 'fire')
            || ($aEl === 'water' && $bEl === 'earth')
            || ($aEl === 'earth' && $bEl === 'water');

        return $complementary ? 0.6 : 0.3;
    }

    /**
     * Intentionally partial matrix for easy extension.
     * Missing combinations fall back to element-based logic.
     *
     * @return array<string, array<string, float>>
     */
    private function zodiacCompatibilityMatrix(): array
    {
        return [
            'Aries' => ['Leo' => 0.9, 'Sagittarius' => 0.9, 'Gemini' => 0.8, 'Aquarius' => 0.8, 'Aries' => 1.0],
            'Taurus' => ['Virgo' => 0.9, 'Capricorn' => 0.9, 'Cancer' => 0.8, 'Pisces' => 0.8, 'Taurus' => 1.0],
            'Gemini' => ['Libra' => 0.9, 'Aquarius' => 0.9, 'Aries' => 0.8, 'Leo' => 0.8, 'Gemini' => 1.0],
            'Cancer' => ['Scorpio' => 0.9, 'Pisces' => 0.9, 'Taurus' => 0.8, 'Virgo' => 0.8, 'Cancer' => 1.0],
            'Leo' => ['Aries' => 0.9, 'Sagittarius' => 0.9, 'Gemini' => 0.8, 'Libra' => 0.8, 'Leo' => 1.0],
            'Virgo' => ['Taurus' => 0.9, 'Capricorn' => 0.9, 'Cancer' => 0.8, 'Scorpio' => 0.8, 'Virgo' => 1.0],
            'Libra' => ['Gemini' => 0.9, 'Aquarius' => 0.9, 'Leo' => 0.8, 'Sagittarius' => 0.8, 'Libra' => 1.0],
            'Scorpio' => ['Cancer' => 0.9, 'Pisces' => 0.9, 'Virgo' => 0.8, 'Capricorn' => 0.8, 'Scorpio' => 1.0],
            'Sagittarius' => ['Aries' => 0.9, 'Leo' => 0.9, 'Libra' => 0.8, 'Aquarius' => 0.8, 'Sagittarius' => 1.0],
            'Capricorn' => ['Taurus' => 0.9, 'Virgo' => 0.9, 'Scorpio' => 0.8, 'Pisces' => 0.8, 'Capricorn' => 1.0],
            'Aquarius' => ['Gemini' => 0.9, 'Libra' => 0.9, 'Aries' => 0.8, 'Sagittarius' => 0.8, 'Aquarius' => 1.0],
            'Pisces' => ['Cancer' => 0.9, 'Scorpio' => 0.9, 'Taurus' => 0.8, 'Capricorn' => 0.8, 'Pisces' => 1.0],
        ];
    }

    /**
     * @param  array{interests:float,mbti:?float,zodiac:?float}  $similarities
     * @param  array{interests:float,mbti:float,zodiac:float}  $usedWeights
     */
    private function calculateFinalScore(array $similarities, array $usedWeights): int
    {
        $final = ($similarities['interests'] * $usedWeights['interests'])
            + (($similarities['mbti'] ?? 0.0) * $usedWeights['mbti'])
            + (($similarities['zodiac'] ?? 0.0) * $usedWeights['zodiac']);

        return (int) round($this->clamp01($final) * 100);
    }

    /**
     * @param  array{interests:float,mbti:?float,zodiac:?float}  $similarities
     * @param  array{interests:float,mbti:float,zodiac:float}  $weightsInput
     * @param  array{interests:float,mbti:float,zodiac:float}  $usedWeights
     * @param  string[]  $skippedFactors
     * @param  string[]  $interestNotes
     * @return string[]
     */
    private function buildExplanation(
        array $similarities,
        array $weightsInput,
        array $usedWeights,
        array $skippedFactors,
        array $interestNotes
    ): array {
        $messages = [];
        $messages[] = sprintf(
            'Input weights normalized: interests %.2f, mbti %.2f, zodiac %.2f.',
            $weightsInput['interests'],
            $weightsInput['mbti'],
            $weightsInput['zodiac']
        );

        if (!empty($skippedFactors)) {
            $messages[] = 'Skipped factors due to missing data: ' . implode(', ', $skippedFactors) . '.';
            $messages[] = sprintf(
                'Redistributed weights: interests %.2f, mbti %.2f, zodiac %.2f.',
                $usedWeights['interests'],
                $usedWeights['mbti'],
                $usedWeights['zodiac']
            );
        }

        foreach ($interestNotes as $note) {
            $messages[] = $note;
        }

        $messages[] = sprintf(
            'Similarities -> interests %.2f, mbti %s, zodiac %s.',
            $similarities['interests'],
            $similarities['mbti'] === null ? 'n/a' : number_format($similarities['mbti'], 2),
            $similarities['zodiac'] === null ? 'n/a' : number_format($similarities['zodiac'], 2)
        );

        return $messages;
    }

    private function clampWeightPercent(mixed $value): float
    {
        if (!is_numeric($value)) {
            return 0.0;
        }

        return max(0.0, min(100.0, (float) $value));
    }

    private function clamp01(float $value): float
    {
        return max(0.0, min(1.0, $value));
    }
}
