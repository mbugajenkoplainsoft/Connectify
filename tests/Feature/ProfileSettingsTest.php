<?php

use App\Models\Conversation;
use App\Models\Horoscope;
use App\Models\HoroscopeSign;
use App\Models\HoroscopeType;
use App\Models\InterestTag;
use App\Models\Matching;
use App\Models\Message;
use App\Models\Profile;
use App\Models\SettingsUser;
use App\Models\User;
use App\Services\AstrologyService;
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

function createFullChartHoroscope(string $signName = 'Aries'): Horoscope
{
    $sign = HoroscopeSign::firstOrCreate(['name' => $signName]);
    $type = HoroscopeType::firstOrCreate(['name' => 'Sun']);

    return Horoscope::create([
        'hs_id' => $sign->id,
        'ht_id' => $type->id,
        'degree' => 12.5,
        'longitude' => 12.5,
        'house_number' => 1,
        'is_retrograde' => false,
        'is_full_chart' => true,
        'house_cusps' => [
            1 => ['sign' => $signName, 'degree' => 0.0, 'cusp' => 0.0],
        ],
        'birth_location' => 'Vienna, Austria',
        'birth_timezone' => 'Europe/Vienna',
        'birth_datetime_utc' => now()->subYears(25),
    ]);
}

function bindFakeSynastryService(): void
{
    app()->instance(AstrologyService::class, new class extends AstrologyService {
        public function getSynastry(array $chartDataA, array $chartDataB): array
        {
            return ['interaspects' => []];
        }
    });
}

test('birthdate updates synchronize default sun sign when no full chart exists', function () {
    $user = User::factory()->create();
    $profile = createProfileForUser($user, [
        'birthdate' => '1995-01-05 00:00:00',
        'gender' => 1,
        'horoscope_id' => null,
    ]);

    $this->actingAs($user)
        ->patch(route('hub.profile.information.update'), [
            'email' => $user->email,
            'birthdate' => '1999-04-10',
            'gender' => 1,
        ])
        ->assertRedirect(route('hub.profile.information'));

    $profile->refresh()->load('horoscope.horoscope_sign', 'horoscope.horoscope_type');

    expect($profile->horoscope_id)->not->toBeNull();
    expect($profile->horoscope?->horoscope_type?->name)->toBe('Sun');
    expect($profile->horoscope?->horoscope_sign?->name)->toBe('Aries');
    expect((bool) $profile->horoscope?->is_full_chart)->toBeFalse();
});

test('birthdate updates keep existing full chart horoscope unchanged', function () {
    $user = User::factory()->create();
    $fullChart = createFullChartHoroscope('Leo');
    $profile = createProfileForUser($user, [
        'birthdate' => '1995-01-05 00:00:00',
        'gender' => 1,
        'horoscope_id' => $fullChart->id,
    ]);

    $this->actingAs($user)
        ->patch(route('hub.profile.information.update'), [
            'email' => $user->email,
            'birthdate' => '1999-04-10',
            'gender' => 1,
        ])
        ->assertRedirect(route('hub.profile.information'));

    $profile->refresh()->load('horoscope.horoscope_sign');

    expect($profile->horoscope_id)->toBe($fullChart->id);
    expect($profile->horoscope?->horoscope_sign?->name)->toBe('Leo');
    expect((bool) $profile->horoscope?->is_full_chart)->toBeTrue();
});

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
            'locale' => 'en',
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

test('preferences page includes onboarding preference fields with saved values', function () {
    $user = User::factory()->create();
    createProfileForUser($user, [
        'connectify_intention' => 'both',
        'is_monogamous' => true,
        'relationship_style' => ['long_term', 'based_on_vibes'],
        'friendship_style' => ['online_friends'],
        'match_weight_interests' => 80,
        'match_weight_mbti' => 35,
        'match_weight_zodiac' => 15,
    ]);

    SettingsUser::factory()->create([
        'user_id' => $user->id,
        'preferred_genders' => ['woman', 'non_binary'],
        'connection_filter' => 'exclusive',
        'connection_type' => 'both',
    ]);

    $this->actingAs($user)
        ->get(route('hub.profile.preferences'))
        ->assertOk()
        ->assertSee('name="is_monogamous"', false)
        ->assertSee('name="relationship_style[]"', false)
        ->assertSee('name="friendship_style[]"', false)
        ->assertSee('name="match_weight_interests"', false)
        ->assertSee('name="match_weight_mbti"', false)
        ->assertSee('name="match_weight_zodiac"', false)
        ->assertSee('interests: 80', false)
        ->assertSee('mbti: 35', false)
        ->assertSee('zodiac: 15', false)
        ->assertSee('value="exclusive"', false);
});

test('preferences page can update onboarding preference fields', function () {
    $user = User::factory()->create();
    createProfileForUser($user, [
        'connectify_intention' => 'relationship',
        'is_monogamous' => true,
        'relationship_style' => ['long_term'],
        'friendship_style' => null,
    ]);

    SettingsUser::factory()->create([
        'user_id' => $user->id,
        'preferred_genders' => ['woman'],
        'connection_filter' => null,
        'connection_type' => 'romantic',
    ]);

    $this->actingAs($user)
        ->patch(route('hub.profile.preferences.update'), [
            'connectify_intention' => 'both',
            'connection_filter' => 'exclusive',
            'preferred_genders' => ['man', 'non_binary'],
            'is_monogamous' => '0',
            'relationship_style' => ['short_term', 'open_to_anything'],
            'friendship_style' => ['activity_partners', 'online_friends'],
            'match_weight_interests' => 65,
            'match_weight_mbti' => 25,
            'match_weight_zodiac' => 10,
        ])
        ->assertRedirect(route('hub.profile.preferences'));

    $profile = Profile::where('user_id', $user->id)->firstOrFail();
    $settings = SettingsUser::where('user_id', $user->id)->firstOrFail();

    expect($profile->connectify_intention)->toBe('both');
    expect($profile->is_monogamous)->toBeFalse();
    expect($profile->relationship_style)->toBe(['short_term', 'open_to_anything']);
    expect($profile->friendship_style)->toBe(['activity_partners', 'online_friends']);
    expect($profile->match_weight_interests)->toBe(65);
    expect($profile->match_weight_mbti)->toBe(25);
    expect($profile->match_weight_zodiac)->toBe(10);

    expect($settings->preferred_genders)->toBe(['man', 'non_binary']);
    expect($settings->connection_filter)->toBe('exclusive');
    expect($settings->connection_type)->toBe('both');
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

test('private profiles stay hidden in matching but show a private notice on direct view', function () {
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
        ->assertOk()
        ->assertSee('Private Profile')
        ->assertSee('This profile is set to private.')
        ->assertDontSee('Location:')
        ->assertDontSee('Request Match');
});

test('private profiles stay hidden in the waiting area sent requests list', function () {
    $viewer = User::factory()->create();
    $target = User::factory()->create();

    createProfileForUser($viewer, [
        'display_name' => 'Viewer Person',
        'username' => 'viewer_waiting_private',
    ]);
    createProfileForUser($target, [
        'display_name' => 'Private Waiting Person',
        'username' => 'private_waiting_person',
    ]);

    SettingsUser::factory()->create([
        'user_id' => $viewer->id,
        'profile_visibility' => 'public',
    ]);
    SettingsUser::factory()->create([
        'user_id' => $target->id,
        'profile_visibility' => 'private',
    ]);

    Matching::create([
        'user_id_1' => $viewer->id,
        'user_id_2' => $target->id,
        'status' => Matching::STATUS_PENDING,
        'initiated_at' => now(),
        'match_points' => 21,
    ]);

    $this->actingAs($viewer)
        ->get(route('connectify.waiting'))
        ->assertOk()
        ->assertDontSee('Private Waiting Person');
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

test('matches only profiles can be viewed while a request is pending', function () {
    $viewer = User::factory()->create();
    $target = User::factory()->create();

    createProfileForUser($viewer, [
        'display_name' => 'Viewer Person',
        'username' => 'viewer_person',
    ]);
    $targetProfile = createProfileForUser($target, [
        'display_name' => 'Pending Person',
        'username' => 'pending_person',
    ]);

    SettingsUser::factory()->create([
        'user_id' => $viewer->id,
        'profile_visibility' => 'public',
    ]);
    SettingsUser::factory()->create([
        'user_id' => $target->id,
        'profile_visibility' => 'matches_only',
    ]);

    Matching::create([
        'user_id_1' => $viewer->id,
        'user_id_2' => $target->id,
        'status' => Matching::STATUS_PENDING,
        'initiated_at' => now(),
        'match_points' => 55,
    ]);

    $this->actingAs($viewer)
        ->get(route('connectify.profile.view', $targetProfile->id))
        ->assertOk()
        ->assertSee('Pending Person');
});

test('matches only profiles can be viewed with incoming pending or accepted relationships', function () {
    foreach ([Matching::STATUS_PENDING, Matching::STATUS_ACCEPTED] as $status) {
        $viewer = User::factory()->create();
        $target = User::factory()->create();

        createProfileForUser($viewer, [
            'display_name' => 'Viewer Person',
            'username' => 'viewer_incoming_' . $status,
        ]);
        $targetProfile = createProfileForUser($target, [
            'display_name' => 'Incoming Person',
            'username' => 'incoming_person_' . $status,
        ]);

        SettingsUser::factory()->create([
            'user_id' => $viewer->id,
            'profile_visibility' => 'public',
        ]);
        SettingsUser::factory()->create([
            'user_id' => $target->id,
            'profile_visibility' => 'matches_only',
        ]);

        Matching::create([
            'user_id_1' => $target->id,
            'user_id_2' => $viewer->id,
            'status' => $status,
            'initiated_at' => now(),
            'matched_at' => $status === Matching::STATUS_ACCEPTED ? now() : null,
            'match_points' => 48,
        ]);

        $this->actingAs($viewer)
            ->get(route('connectify.profile.view', $targetProfile->id))
            ->assertOk()
            ->assertSee('Incoming Person');
    }
});

test('matches only profiles are hidden again after denied or blocked relationships', function () {
    foreach ([Matching::STATUS_DENIED, Matching::STATUS_BLOCKED] as $status) {
        $viewer = User::factory()->create();
        $target = User::factory()->create();

        createProfileForUser($viewer, [
            'display_name' => 'Viewer Person',
            'username' => 'viewer_person_' . $status,
        ]);
        $targetProfile = createProfileForUser($target, [
            'display_name' => 'Hidden Person',
            'username' => 'hidden_person_' . $status,
        ]);

        SettingsUser::factory()->create([
            'user_id' => $viewer->id,
            'profile_visibility' => 'public',
        ]);
        SettingsUser::factory()->create([
            'user_id' => $target->id,
            'profile_visibility' => 'matches_only',
        ]);

        Matching::create([
            'user_id_1' => $viewer->id,
            'user_id_2' => $target->id,
            'status' => $status,
            'initiated_at' => now(),
            'match_points' => 33,
        ]);

        $this->actingAs($viewer)
            ->get(route('connectify.profile.view', $targetProfile->id))
            ->assertNotFound();
    }
});

test('matches only profiles stay hidden for incoming denied or blocked relationships', function () {
    foreach ([Matching::STATUS_DENIED, Matching::STATUS_BLOCKED] as $status) {
        $viewer = User::factory()->create();
        $target = User::factory()->create();

        createProfileForUser($viewer, [
            'display_name' => 'Viewer Person',
            'username' => 'viewer_incoming_hidden_' . $status,
        ]);
        $targetProfile = createProfileForUser($target, [
            'display_name' => 'Hidden Incoming Person',
            'username' => 'hidden_incoming_' . $status,
        ]);

        SettingsUser::factory()->create([
            'user_id' => $viewer->id,
            'profile_visibility' => 'public',
        ]);
        SettingsUser::factory()->create([
            'user_id' => $target->id,
            'profile_visibility' => 'matches_only',
        ]);

        Matching::create([
            'user_id_1' => $target->id,
            'user_id_2' => $viewer->id,
            'status' => $status,
            'initiated_at' => now(),
            'match_points' => 33,
        ]);

        $this->actingAs($viewer)
            ->get(route('connectify.profile.view', $targetProfile->id))
            ->assertNotFound();
    }
});

test('matches only synastry access allows pending requests and blocks blocked ones', function () {
    bindFakeSynastryService();

    $viewer = User::factory()->create();
    $target = User::factory()->create();

    createProfileForUser($viewer, [
        'display_name' => 'Viewer Person',
        'username' => 'viewer_person',
        'horoscope_id' => createFullChartHoroscope('Aries')->id,
    ]);
    $targetProfile = createProfileForUser($target, [
        'display_name' => 'Synastry Person',
        'username' => 'synastry_person',
        'horoscope_id' => createFullChartHoroscope('Leo')->id,
    ]);

    SettingsUser::factory()->create([
        'user_id' => $viewer->id,
        'profile_visibility' => 'public',
    ]);
    SettingsUser::factory()->create([
        'user_id' => $target->id,
        'profile_visibility' => 'matches_only',
    ]);

    $matching = Matching::create([
        'user_id_1' => $viewer->id,
        'user_id_2' => $target->id,
        'status' => Matching::STATUS_PENDING,
        'initiated_at' => now(),
        'match_points' => 61,
    ]);

    $this->actingAs($viewer)
        ->post(route('connectify.horoscope-matching.calculate'), [
            'profile_b_id' => $targetProfile->id,
        ])
        ->assertOk()
        ->assertSee('Synastry Person');

    $matching->update(['status' => Matching::STATUS_BLOCKED]);

    $this->actingAs($viewer)
        ->post(route('connectify.horoscope-matching.calculate'), [
            'profile_b_id' => $targetProfile->id,
        ])
        ->assertNotFound();
});

test('matches only synastry blocks incoming denied or blocked relationships', function () {
    bindFakeSynastryService();

    foreach ([Matching::STATUS_DENIED, Matching::STATUS_BLOCKED] as $status) {
        $viewer = User::factory()->create();
        $target = User::factory()->create();

        createProfileForUser($viewer, [
            'display_name' => 'Viewer Person',
            'username' => 'viewer_synastry_hidden_' . $status,
            'horoscope_id' => createFullChartHoroscope('Aries')->id,
        ]);
        $targetProfile = createProfileForUser($target, [
            'display_name' => 'Blocked Incoming Person',
            'username' => 'blocked_incoming_' . $status,
            'horoscope_id' => createFullChartHoroscope('Leo')->id,
        ]);

        SettingsUser::factory()->create([
            'user_id' => $viewer->id,
            'profile_visibility' => 'public',
        ]);
        SettingsUser::factory()->create([
            'user_id' => $target->id,
            'profile_visibility' => 'matches_only',
        ]);

        Matching::create([
            'user_id_1' => $target->id,
            'user_id_2' => $viewer->id,
            'status' => $status,
            'initiated_at' => now(),
            'match_points' => 29,
        ]);

        $this->actingAs($viewer)
            ->post(route('connectify.horoscope-matching.calculate'), [
                'profile_b_id' => $targetProfile->id,
            ])
            ->assertNotFound();
    }
});

test('interest selections reject unapproved tags', function () {
    $user = User::factory()->create();
    $profile = createProfileForUser($user);

    $approvedTag = InterestTag::create([
        'name' => 'Approved Tag',
        'definition' => 'Approved',
        'approval_status' => InterestTag::STATUS_APPROVED,
        'category_id' => null,
    ]);
    $pendingTag = InterestTag::create([
        'name' => 'Pending Tag',
        'definition' => 'Pending',
        'approval_status' => InterestTag::STATUS_PENDING,
        'category_id' => null,
    ]);

    $this->actingAs($user)
        ->from(route('hub.profile.interests'))
        ->post(route('hub.profile.interests.save'), [
            'interests' => [$approvedTag->id, $pendingTag->id],
        ])
        ->assertRedirect(route('hub.profile.interests'))
        ->assertSessionHasErrors('interests.1');

    $this->assertDatabaseMissing('interest_tag_profile', [
        'profile_id' => $profile->id,
        'interest_tag_id' => $approvedTag->id,
    ]);
    $this->assertDatabaseMissing('interest_tag_profile', [
        'profile_id' => $profile->id,
        'interest_tag_id' => $pendingTag->id,
    ]);
});

test('public profiles only render approved interests', function () {
    $viewer = User::factory()->create();
    $target = User::factory()->create();

    createProfileForUser($viewer, [
        'display_name' => 'Viewer Person',
        'username' => 'viewer_interest_filter',
    ]);
    $targetProfile = createProfileForUser($target, [
        'display_name' => 'Interest Filter Person',
        'username' => 'interest_filter_person',
    ]);

    SettingsUser::factory()->create([
        'user_id' => $viewer->id,
        'profile_visibility' => 'public',
    ]);
    SettingsUser::factory()->create([
        'user_id' => $target->id,
        'profile_visibility' => 'public',
    ]);

    $approvedTag = InterestTag::create([
        'name' => 'Approved Public Tag',
        'definition' => 'Approved',
        'approval_status' => InterestTag::STATUS_APPROVED,
        'category_id' => null,
    ]);
    $pendingTag = InterestTag::create([
        'name' => 'Hidden Pending Tag',
        'definition' => 'Pending',
        'approval_status' => InterestTag::STATUS_PENDING,
        'category_id' => null,
    ]);

    $targetProfile->interest_tags()->attach([$approvedTag->id, $pendingTag->id]);

    $this->actingAs($viewer)
        ->get(route('connectify.profile.view', $targetProfile->id))
        ->assertOk()
        ->assertSee('Approved Public Tag')
        ->assertDontSee('Hidden Pending Tag');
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
    $payload = json_decode($response->streamedContent(), true, 512, JSON_THROW_ON_ERROR);

    expect($payload['user']['fname'] ?? null)->toBe($user->fname);
    expect($payload['user']['lname'] ?? null)->toBe($user->lname);
    expect($payload['user'])->not->toHaveKey('name');
    expect($payload['profile']['display_name'] ?? null)->toBe('Export Owner');
    expect($payload['messages'][0]['body'] ?? null)->toBe('Hello export');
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
