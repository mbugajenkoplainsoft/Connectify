<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertRedirect(route('landing', ['panel' => 'login'], absolute: false));
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();
    $guardKey = Auth::guard('web')->getName();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertCredentials([
        'email' => $user->email,
        'password' => 'password',
    ]);
    $response
        ->assertRedirect(route('hub', absolute: false))
        ->assertSessionHas($guardKey, $user->getAuthIdentifier());
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $response = $this->from('/login')->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
    $response
        ->assertRedirect(route('landing', ['panel' => 'login'], absolute: false))
        ->assertSessionHasErrors('email');
});

test('login panel stays open when login fails on landing page', function () {
    $user = User::factory()->create();

    $response = $this->from(route('landing'))->post('/login', [
        'auth_panel' => 'login',
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
    $response
        ->assertRedirect(route('landing', ['panel' => 'login'], absolute: false))
        ->assertSessionHasErrors('email');

    $this->get(route('landing', ['panel' => 'login']))
        ->assertOk()
        ->assertSee("x-data=\"{ panel: 'login' }\"", false);
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/');
});

test('deactivated users can not authenticate using the login screen', function () {
    $user = User::factory()->create([
        'deactivated_at' => now(),
    ]);

    $response = $this->from('/login')->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertGuest();
    $response
        ->assertRedirect(route('landing', ['panel' => 'login'], absolute: false))
        ->assertSessionHasErrors('email');
});
