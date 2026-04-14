<?php

use App\Models\InterestCategory;
use App\Models\InterestTag;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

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
        ->orderBy('id')
        ->get();

    expect($demoUsers)->toHaveCount(25);

    $coreTagIds = InterestTag::query()
        ->whereIn('name', ['Hiking', 'Coffee Brewing', 'Live Music'])
        ->pluck('id')
        ->map(static fn ($id): int => (int) $id)
        ->all();

    expect($coreTagIds)->toHaveCount(3);

    $demoInterestSignatures = [];
    foreach ($demoUsers as $user) {
        $profile = $user->profile()->with('interest_tags')->firstOrFail();
        $selectedTagIds = $profile->interest_tags
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        expect($selectedTagIds)->toHaveCount(5);
        foreach ($coreTagIds as $coreTagId) {
            expect(in_array($coreTagId, $selectedTagIds, true))->toBeTrue();
        }

        sort($selectedTagIds);
        $demoInterestSignatures[] = implode('-', $selectedTagIds);
    }

    expect(count(array_unique($demoInterestSignatures)))->toBeGreaterThan(1);
});
