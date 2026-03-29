<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertRedirect(route('landing', ['panel' => 'register'], absolute: false));
});

test('new users can register', function () {
    $guardKey = Auth::guard('web')->getName();

    $response = $this->post('/register', [
        'fname' => 'Test',
        'lname' => 'User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $user = User::where('email', 'test@example.com')->firstOrFail();

    $this->assertCredentials([
        'email' => 'test@example.com',
        'password' => 'password',
    ]);
    expect($user->hasVerifiedEmail())->toBeFalse();
    $response
        ->assertRedirect(route('verification.notice', absolute: false))
        ->assertSessionHas($guardKey, $user->getAuthIdentifier());
});

test('register panel stays open when registration fails on landing page', function () {
    $response = $this->from(route('landing'))->post('/register', [
        'auth_panel' => 'register',
        'fname' => '',
        'lname' => '',
        'email' => 'invalid-email',
        'password' => 'short',
        'password_confirmation' => 'mismatch',
    ]);

    $this->assertGuest();
    $response
        ->assertRedirect(route('landing', ['panel' => 'register'], absolute: false))
        ->assertSessionHasErrors(['fname', 'lname', 'email', 'password']);

    $this->get(route('landing', ['panel' => 'register']))
        ->assertOk()
        ->assertSee("x-data=\"{ panel: 'register' }\"", false);
});
