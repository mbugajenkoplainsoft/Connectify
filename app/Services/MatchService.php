<?php

namespace App\Services;

use App\Models\Profile;

class MatchService
{
    /**
     * Calculate match score from 0..100 and return diagnostics.
     *
     * @param  array<string, float|int>|null  $weights
     * @return array{
     *   score: int,
     *   similarities: array{interests:?float,mbti:?float,zodiac:?float},
     *   weights_input: array{interests:float,mbti:float,zodiac:float},
     *   weights_effective: array{interests:float,mbti:float,zodiac:float},
     *   ignored: string[]
     * }
     */
    public function calculateMatch(Profile $profileA, Profile $profileB, ?array $weights = null): array
    {
        $profileA->loadMissing(['interest_tags', 'mbti', 'horoscope.horoscope_sign']);
        $profileB->loadMissing(['interest_tags', 'mbti', 'horoscope.horoscope_sign']);

        $similarities = [
            'interests' => $this->interestSimilarity($profileA, $profileB),
            'mbti' => $this->mbtiSimilarity($profileA, $profileB),
            'zodiac' => $this->zodiacSimilarity($profileA, $profileB),
        ];

        $normalizedInput = $this->normalizeInputWeights($weights);
        $effectiveWeights = $this->normalizeEffectiveWeights($normalizedInput, $similarities);

        $final = 0.0;
        foreach ($effectiveWeights as $factor => $weight) {
            $similarity = $similarities[$factor];
            if ($similarity !== null) {
                $final += $similarity * $weight;
            }
        }

        $ignored = [];
        foreach ($similarities as $factor => $value) {
            if ($value === null) {
                $ignored[] = $factor;
            }
        }

        return [
            'score' => (int) round($final * 100),
            'similarities' => $similarities,
            'weights_input' => $normalizedInput,
            'weights_effective' => $effectiveWeights,
            'ignored' => $ignored,
        ];
    }

    public function calculateScore(Profile $profileA, Profile $profileB, ?array $weights = null): int
    {
        return $this->calculateMatch($profileA, $profileB, $weights)['score'];
    }

    /**
     * Jaccard on tags + optional category overlap boost.
     */
    private function interestSimilarity(Profile $profileA, Profile $profileB): ?float
    {
        $tagsA = $profileA->interest_tags;
        $tagsB = $profileB->interest_tags;

        if ($tagsA->isEmpty() || $tagsB->isEmpty()) {
            return null;
        }

        $idsA = $tagsA->pluck('id')->all();
        $idsB = $tagsB->pluck('id')->all();

        $sharedTags = count(array_intersect($idsA, $idsB));
        $allTags = count(array_unique(array_merge($idsA, $idsB)));
        $tagScore = $allTags > 0 ? ($sharedTags / $allTags) : 0.0;

        $categoriesA = $tagsA->pluck('category_id')->filter()->unique()->values()->all();
        $categoriesB = $tagsB->pluck('category_id')->filter()->unique()->values()->all();

        if (empty($categoriesA) || empty($categoriesB)) {
            return $this->clamp01($tagScore);
        }

        $sharedCategories = count(array_intersect($categoriesA, $categoriesB));
        $allCategories = count(array_unique(array_merge($categoriesA, $categoriesB)));
        $categoryScore = $allCategories > 0 ? ($sharedCategories / $allCategories) : 0.0;

        return $this->clamp01(($tagScore * 0.7) + ($categoryScore * 0.3));
    }

    /**
     * Exact match: 1.0, otherwise letter-overlap ratio (0.0..0.75).
     */
    private function mbtiSimilarity(Profile $profileA, Profile $profileB): ?float
    {
        if (!$profileA->mbti || !$profileB->mbti) {
            return null;
        }

        $typeA = strtoupper((string) $profileA->mbti->type);
        $typeB = strtoupper((string) $profileB->mbti->type);

        if (strlen($typeA) !== 4 || strlen($typeB) !== 4) {
            return null;
        }

        if ($typeA === $typeB) {
            return 1.0;
        }

        $same = 0;
        for ($i = 0; $i < 4; $i++) {
            if ($typeA[$i] === $typeB[$i]) {
                $same++;
            }
        }

        return $this->clamp01($same / 4);
    }

    /**
     * Same sign: 1.0, same element: 0.65, complementary elements: 0.35, else: 0.15.
     */
    private function zodiacSimilarity(Profile $profileA, Profile $profileB): ?float
    {
        $signA = $profileA->horoscope?->horoscope_sign?->name;
        $signB = $profileB->horoscope?->horoscope_sign?->name;

        if (!$signA || !$signB) {
            return null;
        }

        if ($signA === $signB) {
            return 1.0;
        }

        $elementMap = [
            'Aries' => 'fire', 'Leo' => 'fire', 'Sagittarius' => 'fire',
            'Taurus' => 'earth', 'Virgo' => 'earth', 'Capricorn' => 'earth',
            'Gemini' => 'air', 'Libra' => 'air', 'Aquarius' => 'air',
            'Cancer' => 'water', 'Scorpio' => 'water', 'Pisces' => 'water',
        ];

        $elementA = $elementMap[$signA] ?? null;
        $elementB = $elementMap[$signB] ?? null;

        if (!$elementA || !$elementB) {
            return null;
        }

        if ($elementA === $elementB) {
            return 0.65;
        }

        $isComplementary =
            ($elementA === 'fire' && $elementB === 'air') ||
            ($elementA === 'air' && $elementB === 'fire') ||
            ($elementA === 'water' && $elementB === 'earth') ||
            ($elementA === 'earth' && $elementB === 'water');

        return $isComplementary ? 0.35 : 0.15;
    }

    /**
     * @param  array<string, float|int>|null  $weights
     * @return array{interests:float,mbti:float,zodiac:float}
     */
    private function normalizeInputWeights(?array $weights): array
    {
        $defaults = config('matching.weights', [
            'interests' => 0.7,
            'mbti' => 0.2,
            'zodiac' => 0.1,
        ]);

        $input = [
            'interests' => (float) ($weights['interests'] ?? $weights['interest'] ?? $defaults['interests'] ?? 0.7),
            'mbti' => (float) ($weights['mbti'] ?? $defaults['mbti'] ?? 0.2),
            'zodiac' => (float) ($weights['zodiac'] ?? $weights['horoscope'] ?? $defaults['zodiac'] ?? 0.1),
        ];

        foreach ($input as $key => $value) {
            $input[$key] = max(0.0, $value);
        }

        $sum = array_sum($input);
        if ($sum <= 0) {
            return ['interests' => 0.7, 'mbti' => 0.2, 'zodiac' => 0.1];
        }

        foreach ($input as $key => $value) {
            $input[$key] = $value / $sum;
        }

        return $input;
    }

    /**
     * Redistribute weights only among factors with available data.
     *
     * @param  array{interests:float,mbti:float,zodiac:float}  $weights
     * @param  array{interests:?float,mbti:?float,zodiac:?float}  $similarities
     * @return array{interests:float,mbti:float,zodiac:float}
     */
    private function normalizeEffectiveWeights(array $weights, array $similarities): array
    {
        $active = [];
        foreach ($similarities as $factor => $value) {
            if ($value !== null) {
                $active[$factor] = $weights[$factor];
            }
        }

        if (empty($active)) {
            return ['interests' => 0.0, 'mbti' => 0.0, 'zodiac' => 0.0];
        }

        $sum = array_sum($active);
        if ($sum <= 0) {
            $equal = 1.0 / count($active);
            return [
                'interests' => isset($active['interests']) ? $equal : 0.0,
                'mbti' => isset($active['mbti']) ? $equal : 0.0,
                'zodiac' => isset($active['zodiac']) ? $equal : 0.0,
            ];
        }

        return [
            'interests' => isset($active['interests']) ? ($active['interests'] / $sum) : 0.0,
            'mbti' => isset($active['mbti']) ? ($active['mbti'] / $sum) : 0.0,
            'zodiac' => isset($active['zodiac']) ? ($active['zodiac'] / $sum) : 0.0,
        ];
    }

    private function clamp01(float $value): float
    {
        return max(0.0, min(1.0, $value));
    }
}
