<?php

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertRedirect(route('landing', ['panel' => 'register'], absolute: false));
});

test('new users can register', function () {
    $response = $this->post('/register', [
        'fname' => 'Test',
        'lname' => 'User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('verification.notice', absolute: false));
});

test('register panel stays open when registration fails on landing page', function () {
    $response = $this->followingRedirects()->from(route('landing'))->post('/register', [
        'auth_panel' => 'register',
        'fname' => '',
        'lname' => '',
        'email' => 'invalid-email',
        'password' => 'short',
        'password_confirmation' => 'mismatch',
    ]);

    $this->assertGuest();
    $response
        ->assertOk()
        ->assertSee("x-data=\"{ panel: 'register' }\"", false)
        ->assertSee('The fname field is required.');
});
