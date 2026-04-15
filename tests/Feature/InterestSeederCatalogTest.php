<?php

use App\Models\InterestCategory;
use App\Models\InterestTag;
use App\Models\User;
use App\Services\MatchService;
use Database\Seeders\DatabaseSeeder;

/**
 * Mirror grouped demo sizing from DemoAccountProvisioner:
 * mostly 3er groups, with a final 4-group when one user would remain.
 *
 * @return array<int, int>
 */
function demoGroupSizes(int $count): array
{
    if ($count <= 0) {
        return [];
    }

    $groupsOfThree = intdiv($count, 3);
    $remainder = $count % 3;

    if ($remainder === 0) {
        return array_fill(0, $groupsOfThree, 3);
    }

    if ($remainder === 1 && $groupsOfThree >= 1) {
        $sizes = array_fill(0, $groupsOfThree - 1, 3);
        $sizes[] = 4;

        return $sizes;
    }

    if ($remainder === 2) {
        $sizes = array_fill(0, $groupsOfThree, 3);
        $sizes[] = 2;

        return $sizes;
    }

    return [$count];
}

/**
 * @param  array<int, int>  $a
 * @param  array<int, int>  $b
 */
function sharedTagCount(array $a, array $b): int
{
    return count(array_intersect($a, $b));
}

test('interest seeder builds curated catalogue and demo profile interests', function () {
    $this->seed(DatabaseSeeder::class);

    $categories = InterestCategory::query()
        ->withCount('interest_tags')
        ->get();

    expect($categories)->toHaveCount(15);
    expect(
        $categories->every(static fn (InterestCategory $category): bool => $category->interest_tags_count === 8)
    )->toBeTrue();

    $allTags = InterestTag::query()->get(['id', 'name', 'approval_status', 'category_id']);

    expect($allTags)->toHaveCount(120);
    expect(
        $allTags->every(static fn (InterestTag $tag): bool => $tag->approval_status === InterestTag::STATUS_APPROVED)
    )->toBeTrue();
    expect(
        $allTags->every(static fn (InterestTag $tag): bool => $tag->category_id !== null)
    )->toBeTrue();
    expect($allTags->pluck('name')->unique()->count())->toBe($allTags->count());

    $demoUsers = User::query()
        ->where('email', 'like', 'user%@test.com')
        ->orderBy('email')
        ->get();

    expect($demoUsers)->toHaveCount(25);

    $demoTagsByNumber = [];
    $profilesByDemoNumber = [];
    $demoInterestSignatures = [];
    foreach ($demoUsers as $user) {
        expect(preg_match('/^user([1-9][0-9]*)@test\.com$/', $user->email, $matches))->toBe(1);
        $demoNumber = (int) $matches[1];

        $profile = $user->profile()->with('interest_tags')->firstOrFail();
        $profilesByDemoNumber[$demoNumber] = $profile;
        $selectedTagIds = $profile->interest_tags
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();
        sort($selectedTagIds);

        expect($selectedTagIds)->toHaveCount(12);
        $demoTagsByNumber[$demoNumber] = $selectedTagIds;
        $demoInterestSignatures[] = implode('-', $selectedTagIds);
    }

    // Every demo user should have a different full 12-tag signature.
    expect(count(array_unique($demoInterestSignatures)))->toBe(count($demoUsers));

    // Within each 3er/4er demo group, users share stronger overlap than across groups.
    $orderedNumbers = array_keys($demoTagsByNumber);
    sort($orderedNumbers);

    $groupedNumbers = [];
    $cursor = 0;
    foreach (demoGroupSizes(count($orderedNumbers)) as $size) {
        $groupedNumbers[] = array_slice($orderedNumbers, $cursor, $size);
        $cursor += $size;
    }

    foreach ($groupedNumbers as $groupIndex => $groupNumbers) {
        for ($i = 0; $i < count($groupNumbers); $i++) {
            for ($j = $i + 1; $j < count($groupNumbers); $j++) {
                $sharedWithinGroup = sharedTagCount(
                    $demoTagsByNumber[$groupNumbers[$i]],
                    $demoTagsByNumber[$groupNumbers[$j]]
                );
                expect($sharedWithinGroup)->toBeGreaterThanOrEqual(9);
            }
        }

        if (!isset($groupedNumbers[$groupIndex + 1])) {
            continue;
        }

        $currentAnchor = $groupNumbers[0];
        $nextAnchor = $groupedNumbers[$groupIndex + 1][0];
        $sharedAcrossGroups = sharedTagCount(
            $demoTagsByNumber[$currentAnchor],
            $demoTagsByNumber[$nextAnchor]
        );

        $sharedWithinAnchorPair = sharedTagCount(
            $demoTagsByNumber[$groupNumbers[0]],
            $demoTagsByNumber[$groupNumbers[1]]
        );

        expect($sharedWithinAnchorPair)->toBeGreaterThan($sharedAcrossGroups);
    }

    $matchService = app(MatchService::class);
    $firstGroup = $groupedNumbers[0];
    $secondGroup = $groupedNumbers[1];

    $withinScore = $matchService->interestBreakdown(
        $profilesByDemoNumber[$firstGroup[0]],
        $profilesByDemoNumber[$firstGroup[1]]
    )['interest_score'];
    $acrossScore = $matchService->interestBreakdown(
        $profilesByDemoNumber[$firstGroup[0]],
        $profilesByDemoNumber[$secondGroup[0]]
    )['interest_score'];

    expect($withinScore)->toBeGreaterThan($acrossScore + 0.20);
});

test('german interest catalogue translations are complete for curated categories and tags', function () {
    $this->seed(DatabaseSeeder::class);

    $deCategoryMap = __('ui.interest_catalogue.categories', [], 'de');
    $deCategoryDefinitionMap = __('ui.interest_catalogue.category_definitions', [], 'de');
    $deTagMap = __('ui.interest_catalogue.tags', [], 'de');

    expect($deCategoryMap)->toBeArray()
        ->and($deCategoryDefinitionMap)->toBeArray()
        ->and($deTagMap)->toBeArray();

    $categoryNames = InterestCategory::query()->pluck('name')->all();
    foreach ($categoryNames as $categoryName) {
        expect(array_key_exists($categoryName, $deCategoryMap))->toBeTrue();
        expect(array_key_exists($categoryName, $deCategoryDefinitionMap))->toBeTrue();
    }

    $tagNames = InterestTag::query()->pluck('name')->all();
    foreach ($tagNames as $tagName) {
        expect(array_key_exists($tagName, $deTagMap))->toBeTrue();
    }
});
