<?php

use App\Support\DemoAccountProvisioner;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $password = env('DEMO_USERS_PASSWORD');
        if (!is_string($password) || trim($password) === '') {
            if (config('app.env') === 'production') {
                throw new \RuntimeException('DEMO_USERS_PASSWORD must be set for production demo user provisioning.');
            }

            // Keep non-production environments bootstrappable without extra secrets.
            $password = 'Kennwort1';
        }

        app(DemoAccountProvisioner::class)->provision($password, false);
    }

    public function down(): void
    {
        // Intentionally left blank to avoid deleting production data on rollback.
    }
};
