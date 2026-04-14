<?php

use App\Models\InterestCategory;
use App\Models\InterestTag;
use App\Models\Profile;
use App\Models\SettingsUser;
use App\Models\User;
use App\Services\MatchService;

function createInterestLocalizationProfile(User $user, string $displayName, string $username): Profile
{
    return Profile::create([
        'user_id' => $user->id,
        'username' => $username,
        'display_name' => $displayName,
        'biography' => null,
        'birthdate' => now()->subYears(24),
        'gender' => 0,
        'pronouns' => null,
        'location' => null,
        'prompts' => [],
        'mbti_id' => null,
        'horoscope_id' => null,
        'interests_user_id' => $user->id,
        'match_weight_interests' => 70,
        'match_weight_mbti' => 20,
        'match_weight_zodiac' => 10,
    ]);
}

test('interests page renders german ui and translated curated category and tags', function () {
    $user = User::factory()->create();
    createInterestLocalizationProfile($user, 'German Viewer', 'german_viewer');

    SettingsUser::factory()->create([
        'user_id' => $user->id,
        'locale' => 'de',
        'profile_visibility' => 'public',
    ]);

    $category = InterestCategory::create([
        'name' => 'Outdoor & Adventure',
        'definition' => 'Outdoor activities and adventure pursuits.',
    ]);

    InterestTag::create([
        'name' => 'Hiking',
        'definition' => null,
        'approval_status' => InterestTag::STATUS_APPROVED,
        'category_id' => $category->id,
    ]);

    $this->actingAs($user)
        ->get(route('hub.profile.interests'))
        ->assertOk()
        ->assertSee(__('ui.interests.tag_name_label', [], 'de'))
        ->assertSee(__('ui.interests.category_label', [], 'de'))
        ->assertSee('Outdoor & Abenteuer')
        ->assertSee('Wandern');
});

test('interests page falls back to canonical names for unknown category and tag labels', function () {
    $user = User::factory()->create();
    createInterestLocalizationProfile($user, 'Fallback Viewer', 'fallback_viewer');

    SettingsUser::factory()->create([
        'user_id' => $user->id,
        'locale' => 'de',
        'profile_visibility' => 'public',
    ]);

    $category = InterestCategory::create([
        'name' => 'Custom Community',
        'definition' => 'Custom category definition.',
    ]);

    InterestTag::create([
        'name' => 'Moonwalk Nights',
        'definition' => null,
        'approval_status' => InterestTag::STATUS_APPROVED,
        'category_id' => $category->id,
    ]);

    $this->actingAs($user)
        ->get(route('hub.profile.interests'))
        ->assertOk()
        ->assertSee('Custom Community')
        ->assertSee('Moonwalk Nights');
});

test('interest breakdown uses localized german labels for curated tags', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $profileA = createInterestLocalizationProfile($userA, 'Alice', 'alice_match');
    $profileB = createInterestLocalizationProfile($userB, 'Bob', 'bob_match');

    $outdoorCategory = InterestCategory::create(['name' => 'Outdoor & Adventure', 'definition' => null]);
    $techCategory = InterestCategory::create(['name' => 'Tech & Innovation', 'definition' => null]);
    $filmCategory = InterestCategory::create(['name' => 'Film & Series', 'definition' => null]);

    $hiking = InterestTag::create([
        'name' => 'Hiking',
        'definition' => null,
        'approval_status' => InterestTag::STATUS_APPROVED,
        'category_id' => $outdoorCategory->id,
    ]);
    $coding = InterestTag::create([
        'name' => 'Coding',
        'definition' => null,
        'approval_status' => InterestTag::STATUS_APPROVED,
        'category_id' => $techCategory->id,
    ]);
    $cinema = InterestTag::create([
        'name' => 'Cinema',
        'definition' => null,
        'approval_status' => InterestTag::STATUS_APPROVED,
        'category_id' => $filmCategory->id,
    ]);

    $profileA->interest_tags()->attach([$hiking->id, $coding->id]);
    $profileB->interest_tags()->attach([$hiking->id, $cinema->id]);

    app()->setLocale('de');
    $breakdown = app(MatchService::class)->interestBreakdown($profileA->fresh(), $profileB->fresh());
    app()->setLocale('en');

    expect($breakdown['shared_tags'])->toBe(['Wandern'])
        ->and($breakdown['only_mine_tags'])->toBe(['Programmieren'])
        ->and($breakdown['only_theirs_tags'])->toBe(['Kino']);
});
