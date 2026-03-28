<?php

use App\Helpers\BirthChartMapper;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function createSavedBirthChartUser(): User
{
    $user = User::factory()->create();

    $profile = Profile::create([
        'user_id' => $user->id,
        'username' => 'saved_chart_user_' . $user->id,
        'display_name' => 'Saved Chart User',
        'biography' => null,
        'birthdate' => now()->subYears(25),
        'gender' => 0,
        'pronouns' => null,
        'location' => 'Vienna, Austria',
        'prompts' => [],
        'mbti_id' => null,
        'horoscope_id' => null,
        'interests_user_id' => $user->id,
        'match_weight_interests' => 70,
        'match_weight_mbti' => 20,
        'match_weight_zodiac' => 10,
    ]);

    $houses = [];
    for ($house = 1; $house <= 12; $house++) {
        $cusp = ($house - 1) * 30.0;
        $houses[$house] = [
            'sign' => match ($house) {
                1 => 'Aries',
                2 => 'Taurus',
                3 => 'Gemini',
                4 => 'Cancer',
                5 => 'Leo',
                6 => 'Virgo',
                7 => 'Libra',
                8 => 'Scorpio',
                9 => 'Sagittarius',
                10 => 'Capricorn',
                11 => 'Aquarius',
                default => 'Pisces',
            },
            'degree' => 0.0,
            'cusp' => $cusp,
        ];
    }

    $chartData = [
        'planets' => [
            [
                'name' => 'Sun',
                'sign' => 'Aries',
                'degree' => 15.5,
                'house' => 1,
                'retrograde' => false,
                'longitude' => 15.5,
            ],
            [
                'name' => 'Moon',
                'sign' => 'Taurus',
                'degree' => 4.2,
                'house' => 2,
                'retrograde' => false,
                'longitude' => 34.2,
            ],
        ],
        'extended_points' => [
            [
                'name' => 'Lilith',
                'sign' => 'Leo',
                'degree' => 3.3,
                'house' => 5,
                'retrograde' => false,
                'longitude' => 123.3,
            ],
        ],
        'houses' => $houses,
        'aspects' => [
            [
                'planet1' => 'Sun',
                'planet2' => 'Moon',
                'type' => 'trine',
                'glyph' => '△',
                'orb' => 1.2,
                'applying' => 0.4,
            ],
        ],
        'chart_info' => [
            'location' => 'Vienna, Austria',
            'timezone' => 'Europe/Vienna',
            'datetime_utc' => now()->subYears(25)->toIso8601String(),
            'julian_day' => 2450000.5,
            'sidereal_time' => '12:34:56',
        ],
        '_raw' => [
            'angles' => [
                'ASC' => 0.0,
                'MC' => 270.0,
            ],
            'moon_phase' => [
                'name' => 'Waxing',
                'angle' => 90.0,
            ],
            'sect' => 'DAY',
            'house_system' => 'PLACIDUS',
            'location' => [
                'lat' => 48.2082,
                'lon' => 16.3738,
            ],
        ],
    ];

    $anchor = BirthChartMapper::save($profile, $chartData, [
        'birthdate' => '1995-08-17',
        'birthtime' => '13:45',
        'birthplace' => 'Vienna, Austria',
        'timezone' => 'Europe/Vienna',
    ]);

    $profile->forceFill(['horoscope_id' => $anchor->id])->save();

    return $user;
}

test('saved birth charts rebuild svg payloads from stored chart data', function () {
    $user = createSavedBirthChartUser();
    $sentChartData = null;

    Http::fake([
        '*' => function (HttpRequest $request) use (&$sentChartData) {
            $payload = json_decode($request->body(), true);
            $sentChartData = $payload['chart_data'] ?? null;

            return Http::response([
                'svg_content' => '<svg xmlns="http://www.w3.org/2000/svg"><circle cx="10" cy="10" r="5" /></svg>',
            ], 200);
        },
    ]);

    $this->actingAs($user)
        ->get(route('birthchart.saved'))
        ->assertOk()
        ->assertSee('<circle cx="10" cy="10" r="5"', false);

    expect($sentChartData)->toBeArray();
    expect($sentChartData['planets']['Sun']['lon'] ?? null)->toBe(15.5);
    expect($sentChartData['extended_points']['Lilith']['lon'] ?? null)->toBe(123.3);
    expect((float) ($sentChartData['houses'][0] ?? -1))->toBe(0.0);
    expect($sentChartData['location']['lat'] ?? null)->toBe(48.2082);
    expect($sentChartData['location']['tz'] ?? null)->toBe('Europe/Vienna');
    expect((float) ($sentChartData['angles']['DS'] ?? -1))->toBe(180.0);
    expect((float) ($sentChartData['angles']['IC'] ?? -1))->toBe(90.0);
    expect($sentChartData['aspects'][0]['p1'] ?? null)->toBe('Sun');
    expect($sentChartData['aspects'][0]['p2'] ?? null)->toBe('Moon');
    expect($sentChartData['aspects'][0]['aspect'] ?? null)->toBe('trine');
});
