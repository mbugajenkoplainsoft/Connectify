<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Adding missing columns from concept
            $table->timestamp('last_active_at')->nullable()->after('password');
            $table->timestamp('deactivated_at')->nullable()->after('created_at');
            
            // Note: The concept diagram shows 'password' as longtext, but standard Laravel 
            // uses string(255). I recommend keeping the existing string type for compatibility.
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['last_active_at', 'deactivated_at']);
        });
    }
};