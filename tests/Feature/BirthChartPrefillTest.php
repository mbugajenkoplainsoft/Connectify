<?php

use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('birthchart input prefills birthdate for authenticated users with a profile', function () {
    $user = User::factory()->create();

    Profile::create([
        'user_id' => $user->id,
        'username' => 'prefill_user_' . $user->id,
        'display_name' => 'Prefill User',
        'biography' => null,
        'birthdate' => '1999-04-10 00:00:00',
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

    $this->actingAs($user)
        ->get(route('birthchart.input'))
        ->assertOk()
        ->assertSee('value="1999-04-10"', false);
});

test('birthchart input does not prefill birthdate for guests', function () {
    $this->get(route('birthchart.input'))
        ->assertOk()
        ->assertDontSee('value="1999-04-10"', false);
});

