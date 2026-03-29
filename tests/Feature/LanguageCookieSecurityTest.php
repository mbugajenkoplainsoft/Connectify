<?php

test('language switch sets locale cookie with production-safe flags', function () {
    config()->set('session.domain', 'petzi0.at');
    config()->set('session.secure', true);
    config()->set('session.same_site', 'lax');

    $response = $this->from('/')
        ->post(route('language.switch', 'de'));

    $response->assertRedirect('/');

    $cookie = $response->getCookie('locale');

    expect($cookie)->not->toBeNull();
    expect($cookie?->getValue())->toBe('de');
    expect($cookie?->getDomain())->toBe('petzi0.at');
    expect($cookie?->isSecure())->toBeTrue();
    expect($cookie?->isHttpOnly())->toBeTrue();
    expect($cookie?->getSameSite())->toBe('lax');
});

test('locale middleware refreshes the locale cookie with the session policy', function () {
    config()->set('session.domain', 'petzi0.at');
    config()->set('session.secure', true);
    config()->set('session.same_site', 'lax');

    $response = $this->withCookie('locale', 'en')
        ->get('/');

    $response->assertOk();

    $cookie = $response->getCookie('locale');

    expect($cookie)->not->toBeNull();
    expect($cookie?->getValue())->toBe('en');
    expect($cookie?->getDomain())->toBe('petzi0.at');
    expect($cookie?->isSecure())->toBeTrue();
    expect($cookie?->isHttpOnly())->toBeTrue();
    expect($cookie?->getSameSite())->toBe('lax');
});
