<?php

test('landing page links to the public legal pages', function () {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee(route('legal.imprint'), false)
        ->assertSee(route('legal.privacy'), false);
});

test('imprint page is publicly accessible', function () {
    config()->set('app.locale', 'de');
    app()->setLocale('de');
    $expectedEmail = 'kratzer.petronella@lbs-eibiswald.ac.at';
    config()->set('legal.email', $expectedEmail);

    $this->get(route('legal.imprint'))
        ->assertOk()
        ->assertSee('Impressum')
        ->assertSee('Projektteam Connectify')
        ->assertSee('LBS Eibiswald')
        ->assertSee($expectedEmail);
});

test('privacy page is publicly accessible and lists external providers', function () {
    config()->set('app.locale', 'de');
    app()->setLocale('de');

    $this->get(route('legal.privacy'))
        ->assertOk()
        ->assertSee('Datenschutzerkl', false)
        ->assertSee('Resend')
        ->assertSee('netcup')
        ->assertSee('Nominatim');
});

test('legal pages render with a legacy partial legal config', function () {
    config()->set('app.locale', 'de');
    app()->setLocale('de');
    config()->set('legal', [
        'entity_name' => null,
        'representative' => null,
        'street' => null,
        'postal_code' => null,
        'city' => null,
        'country' => 'Austria',
        'email' => null,
        'privacy_email' => null,
        'phone' => null,
        'business_purpose' => 'Online dating and friendship platform',
        'responsible_for_content' => null,
        'vat_id' => null,
        'trade_register' => null,
        'supervisory_authority' => null,
        'hosting_provider' => 'netcup GmbH',
        'company_form' => null,
    ]);

    $this->get(route('legal.imprint'))
        ->assertOk()
        ->assertSee('Impressum');

    $this->get(route('legal.privacy'))
        ->assertOk()
        ->assertSee('Datenschutzerkl', false);
});
