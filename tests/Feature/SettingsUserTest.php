<?php

use App\Models\SettingsUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('user has a single settings record', function () {
    $settings = SettingsUser::factory()->create();

    expect($settings->user->settings)->not->toBeNull();
    expect($settings->user->settings->is($settings))->toBeTrue();
});

test('settings factory uses the new direct setting fields', function () {
    $settings = SettingsUser::factory()->create([
        'dark_mode' => true,
        'font_size' => 'lg',
        'profile_visibility' => 'matches_only',
    ]);

    expect($settings->dark_mode)->toBeTrue();
    expect($settings->font_size)->toBe('lg');
    expect($settings->profile_visibility)->toBe('matches_only');
});

test('a user cannot have duplicate settings rows', function () {
    $user = User::factory()->create();

    SettingsUser::factory()->create(['user_id' => $user->id]);

    $this->expectException(\Illuminate\Database\QueryException::class);

    SettingsUser::factory()->create(['user_id' => $user->id]);
});
