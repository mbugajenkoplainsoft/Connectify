<?php

use App\Models\Matching;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

test('demo seeder gives every demo user at least two accepted matches', function () {
    $this->seed(DatabaseSeeder::class);

    $demoUsers = User::query()
        ->where('email', 'like', 'user%@test.com')
        ->orderBy('id')
        ->get();

    expect($demoUsers)->toHaveCount(25);

    foreach ($demoUsers as $user) {
        $acceptedMatches = Matching::query()
            ->where('status', Matching::STATUS_ACCEPTED)
            ->where(function ($query) use ($user) {
                $query->where('user_id_1', $user->id)
                    ->orWhere('user_id_2', $user->id);
            })
            ->count();

        expect($acceptedMatches)
            ->toBeGreaterThanOrEqual(
                2,
                "Demo user {$user->email} should always have at least two accepted matches after seeding."
            );
    }
});
