<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Settings Profile Transparency
        Schema::create('settings_profile_transparency', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('definition', 100);
            $table->tinyInteger('toggle')->notNull();
            $table->timestamps();
        });

        // 2. Settings Accessibility
        Schema::create('settings_accessibility', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('definition', 100);
            $table->tinyInteger('toggle')->notNull();
            $table->timestamps();
        });

        // 3. Settings Data Privacy
        Schema::create('settings_data_privacy', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('definition', 100);
            $table->tinyInteger('toggle')->notNull();
            $table->timestamps();
        });

        // 4. Settings Preferences
        Schema::create('settings_preferences', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('definition', 100);
            $table->tinyInteger('toggle')->notNull();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings_profile_transparency');
        Schema::dropIfExists('settings_accessibility');
        Schema::dropIfExists('settings_data_privacy');
        Schema::dropIfExists('settings_preferences');
    }
};