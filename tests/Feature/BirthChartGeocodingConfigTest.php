<?php

use App\Services\AstrologyService;
use Illuminate\Support\Facades\Http;

test('geocoding uses the configured provider settings', function () {
    config()->set('services.geocoding.provider', 'nominatim');
    config()->set('services.geocoding.base_url', 'https://geo.example.test');
    config()->set('services.geocoding.search_path', '/custom-search');
    config()->set('services.geocoding.user_agent', 'Connectify Tests/1.0');
    config()->set('services.geocoding.contact_email', 'privacy@example.test');
    config()->set('services.geocoding.cache_ttl', 60);

    Http::fake([
        'https://geo.example.test/custom-search*' => Http::response([
            ['lat' => '48.2082', 'lon' => '16.3738', 'display_name' => 'Vienna, Austria'],
        ], 200),
    ]);

    $result = app(AstrologyService::class)->geocodeLocation('Vienna, Austria');

    expect($result)->toBe([
        'latitude' => 48.2082,
        'longitude' => 16.3738,
        'display_name' => 'Vienna, Austria',
    ]);

    Http::assertSent(function ($request) {
        return str_starts_with($request->url(), 'https://geo.example.test/custom-search')
            && str_contains($request->url(), 'email=privacy%40example.test')
            && $request->hasHeader('User-Agent', 'Connectify Tests/1.0');
    });
});

test('geocoding can be disabled without making outbound requests', function () {
    config()->set('services.geocoding.provider', 'disabled');

    Http::fake();

    $result = app(AstrologyService::class)->geocodeLocation('Vienna, Austria');

    expect($result)->toBeNull();

    Http::assertNothingSent();
});
