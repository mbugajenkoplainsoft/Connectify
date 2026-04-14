<?php

use App\Models\User;

function productionDemoUsersMigrationPath(): string
{
    $paths = glob(database_path('migrations/*_provision_production_demo_users.php'));

    if ($paths === false || count($paths) !== 1) {
        throw new RuntimeException('Expected exactly one production demo user migration file.');
    }

    return $paths[0];
}

function setDemoUsersPasswordEnv(?string $value): void
{
    if ($value === null) {
        putenv('DEMO_USERS_PASSWORD');
        unset($_ENV['DEMO_USERS_PASSWORD'], $_SERVER['DEMO_USERS_PASSWORD']);

        return;
    }

    putenv("DEMO_USERS_PASSWORD={$value}");
    $_ENV['DEMO_USERS_PASSWORD'] = $value;
    $_SERVER['DEMO_USERS_PASSWORD'] = $value;
}

beforeEach(function () {
    $this->originalAppEnv = config('app.env');
    $this->originalDemoUsersPassword = getenv('DEMO_USERS_PASSWORD');
});

afterEach(function () {
    config(['app.env' => $this->originalAppEnv]);

    if ($this->originalDemoUsersPassword === false) {
        setDemoUsersPasswordEnv(null);

        return;
    }

    setDemoUsersPasswordEnv((string) $this->originalDemoUsersPassword);
});

test('production demo migration provisions users outside production with fallback password', function () {
    config(['app.env' => 'testing']);
    setDemoUsersPasswordEnv(null);

    $migration = require productionDemoUsersMigrationPath();
    $migration->up();

    expect(User::query()->where('email', 'like', 'user%@test.com')->count())->toBe(25);
    expect(User::query()->where('email', 'admin@example.com')->exists())->toBeFalse();
});

test('production demo migration provisions users in production when password is set', function () {
    config(['app.env' => 'production']);
    setDemoUsersPasswordEnv('Kennwort1');

    $migration = require productionDemoUsersMigrationPath();
    $migration->up();

    $demoCount = User::query()->where('email', 'like', 'user%@test.com')->count();

    expect($demoCount)->toBe(25);
    expect(User::query()->where('email', 'admin@example.com')->exists())->toBeFalse();
});

test('production demo migration fails in production when password is missing', function () {
    config(['app.env' => 'production']);
    setDemoUsersPasswordEnv(null);

    $migration = require productionDemoUsersMigrationPath();

    expect(fn () => $migration->up())
        ->toThrow(RuntimeException::class, 'DEMO_USERS_PASSWORD must be set');
});
