<?php

use App\Services\AstrologyService;

function birthChartResultLanguagePayload(): array
{
    return [
        'birthdate' => '1995-08-17',
        'birthtime' => '13:45',
        'birthplace' => 'Vienna, Austria',
        'timezone' => 'Europe/Vienna',
    ];
}

function fakeBirthChartResultLanguageData(): array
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

function bindBirthChartResultLanguageService(): void
{
    app()->instance(AstrologyService::class, new class extends AstrologyService {
        public function getBirthChart(array $data): array
        {
            return fakeBirthChartResultLanguageData();
        }

        public function getSvgChartWheel(array $chartData): ?string
        {
            return null;
        }
    });
}

test('language switch keeps users on birthchart result page after generation', function () {
    bindBirthChartResultLanguageService();

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.21'])
        ->post(route('birthchart.generate'), birthChartResultLanguagePayload())
        ->assertRedirect(route('birthchart.result'));

    $this->get(route('birthchart.result'))
        ->assertOk()
        ->assertSee('Planetary Positions');

    $this->from(route('birthchart.result'))
        ->post(route('language.switch', 'de'))
        ->assertRedirect(route('birthchart.result'));

    $this->get(route('birthchart.result'))
        ->assertOk()
        ->assertSee(trans('ui.birthchart.planetary_positions_title', [], 'de'))
        ->assertDontSee('Enter your birth details to generate your birth chart');
});

test('birthchart result route redirects guests without session data to input form', function () {
    $this->get(route('birthchart.result'))
        ->assertRedirect(route('birthchart.input'));
});
