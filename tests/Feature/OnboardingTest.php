<?php

use App\Models\SettingsUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function validOnboardingPayload(array $overrides = []): array
{
    return array_merge([
        'username' => 'stargazer42',
        'display_name' => 'Stargazer',
        'gender' => '1',
        'pronouns' => 'she/her',
        'birthdate' => now()->subYears(25)->format('Y-m-d'),
        'location' => 'Vienna, Austria',
        'connectify_intention' => 'both',
        'is_monogamous' => '1',
        'relationship_style' => ['long_term'],
        'friendship_style' => ['long_friendship'],
        'preferred_genders' => ['woman'],
        'match_weight_zodiac' => 15,
        'match_weight_mbti' => 35,
        'match_weight_interests' => 80,
    ], $overrides);
}

test('completed onboarding creates the profile and settings record', function () {
    $user = User::factory()->create();
    $birthdate = '1999-04-10';

    $this->actingAs($user)
        ->post(route('onboarding.store'), validOnboardingPayload([
            'birthdate' => $birthdate,
        ]))
        ->assertRedirect(route('hub'));

    $this->assertDatabaseHas('profiles', [
        'user_id' => $user->id,
        'username' => 'stargazer42',
        'display_name' => 'Stargazer',
        'connectify_intention' => 'both',
        'is_monogamous' => true,
        'match_weight_zodiac' => 15,
        'match_weight_mbti' => 35,
        'match_weight_interests' => 80,
    ]);

    $settings = SettingsUser::where('user_id', $user->id)->first();
    $profile = $user->profile()->with('horoscope.horoscope_sign', 'horoscope.horoscope_type')->first();

    expect($settings)->not->toBeNull();
    expect($settings->preferred_genders)->toBe(['woman']);
    expect($settings->connection_type)->toBe('both');
    expect($profile)->not->toBeNull();
    expect($profile->horoscope_id)->not->toBeNull();
    expect($profile->horoscope?->horoscope_type?->name)->toBe('Sun');
    expect($profile->horoscope?->horoscope_sign?->name)->toBe('Aries');
    expect((bool) $profile->horoscope?->is_full_chart)->toBeFalse();
    expect($profile->horoscope?->parent_id)->toBeNull();
});

test('relationship onboarding requires monogamy and relationship style choices', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->from(route('onboarding'))
        ->post(route('onboarding.store'), validOnboardingPayload([
            'connectify_intention' => 'relationship',
            'is_monogamous' => '',
            'relationship_style' => [],
            'friendship_style' => [],
        ]));

    $response
        ->assertRedirect(route('onboarding'))
        ->assertSessionHasErrors(['is_monogamous', 'relationship_style']);
});
