<?php

use App\Services\AstrologyService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

function birthChartLoggingPayload(): array
{
    return [
        'birthdate' => '1995-08-17',
        'birthtime' => '13:45',
        'birthplace' => 'Vienna, Austria',
        'timezone' => 'Europe/Vienna',
    ];
}

function minimalSynastryChart(): array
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
    ];
}

test('birth chart api failures log only anonymized request context', function () {
    Log::spy();

    Http::fake([
        'https://nominatim.openstreetmap.org/search*' => Http::response([
            ['lat' => '48.2082', 'lon' => '16.3738', 'display_name' => 'Vienna, Austria'],
        ], 200),
        '*' => Http::response('upstream-secret-body', 500),
    ]);

    expect(fn () => app(AstrologyService::class)->getBirthChart(birthChartLoggingPayload()))
        ->toThrow(RuntimeException::class);

    Log::shouldHaveReceived('error')->withArgs(function (string $message, array $context): bool {
        if ($message !== 'API request failed') {
            return false;
        }

        $serialized = json_encode($context);

        return isset($context['status'], $context['endpoint'], $context['request_fingerprint'])
            && !array_key_exists('body', $context)
            && !array_key_exists('data', $context)
            && !str_contains($serialized, 'Vienna, Austria')
            && !str_contains($serialized, '1995-08-17')
            && !str_contains($serialized, '13:45')
            && !str_contains($serialized, 'upstream-secret-body');
    })->once();
});

test('synastry api failures omit raw upstream bodies from logs', function () {
    Log::spy();

    Http::fake([
        '*' => Http::response('synastry-secret-body', 500),
    ]);

    expect(fn () => app(AstrologyService::class)->getSynastry(minimalSynastryChart(), minimalSynastryChart()))
        ->toThrow(RuntimeException::class);

    Log::shouldHaveReceived('error')->withArgs(function (string $message, array $context): bool {
        if ($message !== 'AstrologyService: synastry request failed') {
            return false;
        }

        $serialized = json_encode($context);

        return isset($context['status'], $context['endpoint'], $context['request_fingerprint'])
            && !array_key_exists('body', $context)
            && !str_contains($serialized, 'synastry-secret-body');
    })->once();
});

test('geocoding failures log anonymized location hashes only', function () {
    Log::spy();

    $location = 'NoSuchSecretPlace-123';

    Http::fake([
        'https://nominatim.openstreetmap.org/search*' => function () {
            throw new RuntimeException('raw geocoder error');
        },
    ]);

    $result = app(AstrologyService::class)->geocodeLocation($location);

    expect($result)->toBeNull();

    Log::shouldHaveReceived('warning')->withArgs(function (string $message, array $context) use ($location): bool {
        if ($message !== 'Geocoding failed') {
            return false;
        }

        $serialized = json_encode($context);

        return isset($context['location_hash'], $context['exception'])
            && !array_key_exists('location', $context)
            && !array_key_exists('error', $context)
            && !str_contains($serialized, $location)
            && !str_contains($serialized, 'raw geocoder error');
    })->once();
});
