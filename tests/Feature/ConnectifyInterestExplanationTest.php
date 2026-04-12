<?php

use App\Models\InterestCategory;
use App\Models\InterestTag;
use App\Models\Matching;
use App\Models\Profile;
use App\Models\SettingsUser;
use App\Models\User;

function connectifyExplanationCreateProfile(User $user, string $displayName, string $username): Profile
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

/**
 * @return array{0:User,1:Profile}
 */
function connectifyExplanationCreatePublicUser(string $displayName, string $username): array
{
    $user = User::factory()->create();
    $profile = connectifyExplanationCreateProfile($user, $displayName, $username);

    SettingsUser::factory()->create([
        'user_id' => $user->id,
        'profile_visibility' => 'public',
    ]);

    return [$user, $profile];
}

function connectifyExplanationCreateTag(string $name, int $categoryId): InterestTag
{
    return InterestTag::create([
        'name' => $name,
        'definition' => null,
        'approval_status' => InterestTag::STATUS_APPROVED,
        'category_id' => $categoryId,
    ]);
}

function connectifyExplanationAttachInterestSets(Profile $mine, Profile $theirs, int $categoryId): void
{
    $shared = ['Shared A', 'Shared B', 'Shared C', 'Shared D', 'Shared E', 'Shared F', 'Shared G'];
    $mineOnly = ['Mine A', 'Mine B'];
    $theirsOnly = ['Theirs A', 'Theirs B'];

    $mineTagIds = [];
    $theirTagIds = [];

    foreach ($shared as $name) {
        $tag = connectifyExplanationCreateTag($name, $categoryId);
        $mineTagIds[] = $tag->id;
        $theirTagIds[] = $tag->id;
    }

    foreach ($mineOnly as $name) {
        $mineTagIds[] = connectifyExplanationCreateTag($name, $categoryId)->id;
    }

    foreach ($theirsOnly as $name) {
        $theirTagIds[] = connectifyExplanationCreateTag($name, $categoryId)->id;
    }

    $mine->interest_tags()->attach($mineTagIds);
    $theirs->interest_tags()->attach($theirTagIds);
}

test('matching renders interest explanation with comparison sections and tag limit', function () {
    [$viewer, $viewerProfile] = connectifyExplanationCreatePublicUser('Viewer Match', 'viewer_match');
    [, $targetProfile] = connectifyExplanationCreatePublicUser('Target Match', 'target_match');

    $category = InterestCategory::create(['name' => 'Interest Explanation', 'definition' => null]);
    connectifyExplanationAttachInterestSets($viewerProfile, $targetProfile, $category->id);

    $response = $this->actingAs($viewer)->get(route('connectify.matching', ['min_match' => 0]));

    $response->assertOk()
        ->assertSee(__('ui.connectify.interest_breakdown_title'))
        ->assertSee('class="grid gap-3 md:grid-cols-3"', false)
        ->assertSee(__('ui.connectify.interest_breakdown_shared'))
        ->assertSee(__('ui.connectify.interest_breakdown_only_me'))
        ->assertSee(__('ui.connectify.interest_breakdown_only_theirs'))
        ->assertSee(__('ui.connectify.interest_breakdown_more', ['count' => 1]))
        ->assertSee('Shared A')
        ->assertSee('Shared F')
        ->assertDontSee('Shared G');
});

test('waiting area renders the same interest explanation block', function () {
    [$viewer, $viewerProfile] = connectifyExplanationCreatePublicUser('Viewer Waiting', 'viewer_waiting');
    [$targetUser, $targetProfile] = connectifyExplanationCreatePublicUser('Target Waiting', 'target_waiting');

    $category = InterestCategory::create(['name' => 'Interest Explanation Waiting', 'definition' => null]);
    connectifyExplanationAttachInterestSets($viewerProfile, $targetProfile, $category->id);

    Matching::create([
        'user_id_1' => $targetUser->id,
        'user_id_2' => $viewer->id,
        'status' => Matching::STATUS_PENDING,
        'initiated_at' => now(),
        'match_points' => 0,
    ]);

    $response = $this->actingAs($viewer)->get(route('connectify.waiting'));

    $response->assertOk()
        ->assertSee(__('ui.connectify.interest_breakdown_title'))
        ->assertSee('class="grid gap-3 md:grid-cols-3"', false)
        ->assertSee(__('ui.connectify.interest_breakdown_shared'))
        ->assertSee(__('ui.connectify.interest_breakdown_only_me'))
        ->assertSee(__('ui.connectify.interest_breakdown_only_theirs'))
        ->assertSee(__('ui.connectify.interest_breakdown_more', ['count' => 1]))
        ->assertSee('Shared A')
        ->assertSee('Shared F')
        ->assertDontSee('Shared G');
});

test('profile view shows the interest explanation comparison', function () {
    [$viewer, $viewerProfile] = connectifyExplanationCreatePublicUser('Viewer Profile', 'viewer_profile');
    [, $targetProfile] = connectifyExplanationCreatePublicUser('Target Profile', 'target_profile');

    $category = InterestCategory::create(['name' => 'Interest Explanation Profile', 'definition' => null]);
    connectifyExplanationAttachInterestSets($viewerProfile, $targetProfile, $category->id);

    $response = $this->actingAs($viewer)->get(route('connectify.profile.view', $targetProfile->id));

    $response->assertOk()
        ->assertSee(__('ui.connectify.interest_breakdown_title'))
        ->assertSee('class="grid gap-3 md:grid-cols-3"', false)
        ->assertSee(__('ui.connectify.interest_breakdown_shared'))
        ->assertSee(__('ui.connectify.interest_breakdown_only_me'))
        ->assertSee(__('ui.connectify.interest_breakdown_only_theirs'))
        ->assertSee(__('ui.connectify.interest_breakdown_more', ['count' => 1]));
});
