<?php

use App\Services\AstrologyService;

function birthChartRateLimitPayload(): array
{
    return [
        'birthdate' => '1995-08-17',
        'birthtime' => '13:45',
        'birthplace' => 'Vienna, Austria',
        'timezone' => 'Europe/Vienna',
    ];
}

function fakeRateLimitedBirthChartPayload(): array
{
    return [
        'planets' => [
            [
                'name' => 'Sun',
                'sign' => 'Aries',
                'degree' => 12.5,
                'house' => 1,
                'retrograde' => false,
                'longitude' => 12.5,
            ],
        ],
        'extended_points' => [],
        'houses' => [
            1 => ['sign' => 'Aries', 'degree' => 0.0, 'cusp' => 0.0],
        ],
        'aspects' => [],
        'chart_info' => [
            'location' => 'Vienna, Austria',
            'timezone' => 'Europe/Vienna',
            'datetime_utc' => now()->toIso8601String(),
            'julian_day' => 2450000.5,
            'sidereal_time' => '12:34:56',
        ],
        '_raw' => [
            'planets' => [
                'Sun' => [
                    'lon' => 12.5,
                    'sign' => 'Aries',
                    'deg' => 12.5,
                    'house' => 1,
                    'retro' => false,
                ],
            ],
            'houses' => [0.0],
            'angles' => ['ASC' => 0.0, 'MC' => 90.0],
            'location' => ['lat' => 48.2082, 'lon' => 16.3738],
            'moon_phase' => ['name' => 'Full Moon', 'angle' => 180.0],
            'sect' => 'DAY',
            'house_system' => 'PLACIDUS',
        ],
    ];
}

function bindRateLimitedBirthChartService(): void
{
    app()->instance(AstrologyService::class, new class extends AstrologyService {
        public function getBirthChart(array $data): array
        {
            return fakeRateLimitedBirthChartPayload();
        }

        public function getSvgChartWheel(array $chartData): ?string
        {
            return null;
        }
    });
}

test('birth chart post routes share a guest rate limit bucket', function () {
    bindRateLimitedBirthChartService();

    $server = ['REMOTE_ADDR' => '203.0.113.10'];

    $this->withServerVariables($server)
        ->post(route('birthchart.generate'), birthChartRateLimitPayload())
        ->assertRedirect(route('birthchart.result'));

    $this->withServerVariables($server)
        ->postJson(route('birthchart.api'), birthChartRateLimitPayload())
        ->assertOk();

    $this->withServerVariables($server)
        ->post(route('birthchart.generate'), birthChartRateLimitPayload())
        ->assertRedirect(route('birthchart.result'));

    $this->withServerVariables($server)
        ->postJson(route('birthchart.api'), birthChartRateLimitPayload())
        ->assertStatus(429);
});
