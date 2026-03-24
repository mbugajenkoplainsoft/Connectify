<?php

use App\Models\Conversation;
use App\Models\Matching;
use App\Models\Message;
use App\Models\Profile;
use App\Models\SettingsUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createProfileForUser(User $user, array $overrides = []): Profile
{
    return Profile::create(array_merge([
        'user_id' => $user->id,
        'username' => 'user_' . $user->id,
        'display_name' => 'User ' . $user->id,
        'biography' => null,
        'birthdate' => now()->subYears(21),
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
    ], $overrides));
}

test('settings page creates a settings record when missing', function () {
    $user = User::factory()->create();
    createProfileForUser($user);

    expect(SettingsUser::where('user_id', $user->id)->exists())->toBeFalse();

    $this->actingAs($user)
        ->get(route('hub.profile.settings'))
        ->assertOk();

    $this->assertDatabaseHas('settings_user', [
        'user_id' => $user->id,
    ]);
});

test('settings can be updated from the profile settings page', function () {
    $user = User::factory()->create();
    createProfileForUser($user);
    SettingsUser::factory()->create([
        'user_id' => $user->id,
        'dark_mode' => false,
        'high_contrast' => false,
        'reduce_motion' => false,
        'font_size' => 'md',
        'profile_visibility' => 'public',
    ]);

    $this->actingAs($user)
        ->patch(route('hub.profile.settings.update'), [
            'dark_mode' => '1',
            'high_contrast' => '1',
            'reduce_motion' => '1',
            'font_size' => 'xl',
            'profile_visibility' => 'matches_only',
            'allow_data_export' => '1',
            'allow_profile_deactivation' => '1',
        ])
        ->assertRedirect(route('hub.profile.settings'));

    $this->assertDatabaseHas('settings_user', [
        'user_id' => $user->id,
        'dark_mode' => true,
        'high_contrast' => true,
        'reduce_motion' => true,
        'font_size' => 'xl',
        'profile_visibility' => 'matches_only',
        'allow_data_export' => true,
        'allow_profile_deactivation' => true,
        'allow_profile_deletion' => false,
    ]);
});

test('layout includes accessibility classes from settings', function () {
    $user = User::factory()->create();
    createProfileForUser($user);
    SettingsUser::factory()->create([
        'user_id' => $user->id,
        'dark_mode' => true,
        'high_contrast' => true,
        'reduce_motion' => true,
        'font_size' => 'xl',
    ]);

    $this->actingAs($user)
        ->get(route('hub.profile.settings'))
        ->assertOk()
        ->assertSee('theme-dark', false)
        ->assertSee('theme-high-contrast', false)
        ->assertSee('motion-reduce', false)
        ->assertSee('font-scale-xl', false)
        ->assertSee('data-font-size="xl"', false);
});

test('hub page includes reduced motion class when enabled', function () {
    $user = User::factory()->create();
    createProfileForUser($user);
    SettingsUser::factory()->create([
        'user_id' => $user->id,
        'reduce_motion' => true,
    ]);

    $this->actingAs($user)
        ->get(route('hub'))
        ->assertOk()
        ->assertSee('id="hub-scene"', false)
        ->assertSee('motion-reduce', false);
});

test('private profiles are hidden from matching and direct profile views', function () {
    $viewer = User::factory()->create();
    $target = User::factory()->create();

    createProfileForUser($viewer, [
        'display_name' => 'Viewer Person',
        'username' => 'viewer_person',
    ]);
    $targetProfile = createProfileForUser($target, [
        'display_name' => 'Private Person',
        'username' => 'private_person',
    ]);

    SettingsUser::factory()->create([
        'user_id' => $viewer->id,
        'profile_visibility' => 'public',
    ]);
    SettingsUser::factory()->create([
        'user_id' => $target->id,
        'profile_visibility' => 'private',
    ]);

    $this->actingAs($viewer)
        ->get(route('connectify.matching'))
        ->assertOk()
        ->assertDontSee('Private Person');

    $this->actingAs($viewer)
        ->get(route('connectify.profile.view', $targetProfile->id))
        ->assertNotFound();
});

test('matches only profiles can be viewed when a relationship exists', function () {
    $viewer = User::factory()->create();
    $target = User::factory()->create();

    createProfileForUser($viewer, [
        'display_name' => 'Viewer Person',
        'username' => 'viewer_person',
    ]);
    $targetProfile = createProfileForUser($target, [
        'display_name' => 'Matches Only Person',
        'username' => 'matches_only_person',
    ]);

    SettingsUser::factory()->create([
        'user_id' => $viewer->id,
        'profile_visibility' => 'public',
    ]);
    SettingsUser::factory()->create([
        'user_id' => $target->id,
        'profile_visibility' => 'matches_only',
    ]);

    $this->actingAs($viewer)
        ->get(route('connectify.profile.view', $targetProfile->id))
        ->assertNotFound();

    Matching::create([
        'user_id_1' => $viewer->id,
        'user_id_2' => $target->id,
        'status' => Matching::STATUS_ACCEPTED,
        'matched_at' => now(),
        'initiated_at' => now(),
        'match_points' => 88,
    ]);

    $this->actingAs($viewer)
        ->get(route('connectify.profile.view', $targetProfile->id))
        ->assertOk()
        ->assertSee('Matches Only Person');
});

test('data export returns a json download for the authenticated user', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    createProfileForUser($user, ['display_name' => 'Export Owner']);
    createProfileForUser($other, ['display_name' => 'Export Friend']);

    SettingsUser::factory()->create([
        'user_id' => $user->id,
        'allow_data_export' => true,
    ]);

    $matching = Matching::create([
        'user_id_1' => $user->id,
        'user_id_2' => $other->id,
        'status' => Matching::STATUS_ACCEPTED,
        'matched_at' => now(),
        'initiated_at' => now(),
        'match_points' => 77,
    ]);

    $conversation = Conversation::create([
        'matching_id' => $matching->id,
    ]);

    Message::create([
        'conversation_id' => $conversation->id,
        'sender_id' => $user->id,
        'body' => 'Hello export',
    ]);

    $response = $this->actingAs($user)->get(route('hub.profile.settings.export'));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/json');
    expect($response->headers->get('content-disposition'))->toContain('.json');
    $payload = $response->streamedContent();

    expect($payload)->toContain('"display_name": "Export Owner"');
    expect($payload)->toContain('"body": "Hello export"');
});

test('account can be deactivated and deactivated users are logged out', function () {
    $user = User::factory()->create();
    createProfileForUser($user);
    SettingsUser::factory()->create([
        'user_id' => $user->id,
        'allow_profile_deactivation' => true,
    ]);

    $this->actingAs($user)
        ->post(route('hub.profile.settings.deactivate'), [
            'current_password' => 'password',
        ])
        ->assertRedirect('/');

    $this->assertGuest();
    expect($user->fresh()->deactivated_at)->not->toBeNull();
});

test('delete and deactivate actions are blocked when disabled', function () {
    $user = User::factory()->create();
    createProfileForUser($user);
    SettingsUser::factory()->create([
        'user_id' => $user->id,
        'allow_profile_deactivation' => false,
        'allow_profile_deletion' => false,
    ]);

    $this->actingAs($user)
        ->post(route('hub.profile.settings.deactivate'), [
            'current_password' => 'password',
        ])
        ->assertForbidden();

    $this->actingAs($user)
        ->delete(route('profile.destroy'), [
            'password' => 'password',
        ])
        ->assertForbidden();
});
