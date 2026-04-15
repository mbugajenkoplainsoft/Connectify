<?php

use App\Models\Matching;
use App\Models\User;
use App\Support\DemoAccountProvisioner;
use Illuminate\Support\Facades\Hash;

test('demo account provisioner creates full deterministic demo set', function () {
    app(DemoAccountProvisioner::class)->provision('Kennwort1', false);

    $demoUsers = User::query()
        ->where('email', 'like', 'user%@test.com')
        ->orderBy('email')
        ->get();

    expect($demoUsers)->toHaveCount(25);
    expect(User::query()->where('email', 'admin@example.com')->exists())->toBeFalse();

    foreach ($demoUsers as $user) {
        expect($user->email_verified_at)->not->toBeNull();
        expect($user->is_admin)->toBe(0);
        expect(Hash::check('Kennwort1', $user->password))->toBeTrue();

        $profile = $user->profile()->with('interest_tags')->first();
        $settings = $user->settings()->first();

        expect($profile)->not->toBeNull();
        expect($profile->interest_tags)->toHaveCount(12);
        expect($settings)->not->toBeNull();
        expect($settings->connection_type)->toBe('both');
        expect($settings->locale)->toBe('de');

        $acceptedMatches = Matching::query()
            ->where('status', Matching::STATUS_ACCEPTED)
            ->where(function ($query) use ($user): void {
                $query->where('user_id_1', $user->id)
                    ->orWhere('user_id_2', $user->id);
            })
            ->count();

        expect($acceptedMatches)->toBe(2);
    }

    expect(Matching::query()->count())->toBe(25);
});

test('demo account provisioner restores demo users back to target state', function () {
    $provisioner = app(DemoAccountProvisioner::class);
    $provisioner->provision('Kennwort1', false);

    $user = User::query()->where('email', 'user1@test.com')->firstOrFail();
    $user->update([
        'fname' => 'Changed',
        'is_admin' => 1,
        'restricted_until' => now()->addDay(),
    ]);

    $profile = $user->profile()->firstOrFail();
    $profile->update([
        'username' => 'changed_user',
        'match_weight_interests' => 5,
        'match_weight_mbti' => 5,
        'match_weight_zodiac' => 90,
    ]);
    $profile->interest_tags()->sync([]);

    $settings = $user->settings()->firstOrFail();
    $settings->update([
        'locale' => 'en',
        'connection_type' => 'friendship',
    ]);

    Matching::query()->update(['status' => Matching::STATUS_DENIED]);

    $provisioner->provision('Kennwort1', false);

    $user->refresh();
    expect($user->fname)->toBe('Helene');
    expect($user->lname)->toBe('Fischer');
    expect($user->is_admin)->toBe(0);
    expect($user->restricted_until)->toBeNull();

    $profile->refresh();
    expect($profile->username)->toBe('user1');
    expect($profile->gender)->toBe(2);
    expect($profile->match_weight_interests)->toBe(70);
    expect($profile->match_weight_mbti)->toBe(20);
    expect($profile->match_weight_zodiac)->toBe(10);
    expect($profile->interest_tags()->count())->toBe(12);

    $settings->refresh();
    expect($settings->locale)->toBe('de');
    expect($settings->connection_type)->toBe('both');

    $demoUsers = User::query()->where('email', 'like', 'user%@test.com')->get();
    foreach ($demoUsers as $demoUser) {
        $acceptedMatches = Matching::query()
            ->where('status', Matching::STATUS_ACCEPTED)
            ->where(function ($query) use ($demoUser): void {
                $query->where('user_id_1', $demoUser->id)
                    ->orWhere('user_id_2', $demoUser->id);
            })
            ->count();

        expect($acceptedMatches)->toBe(2);
    }

    expect(Matching::query()->count())->toBe(25);
});
