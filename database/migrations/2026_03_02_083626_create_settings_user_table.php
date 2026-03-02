<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            
            // Foreign keys to the settings lookup tables created in step 10
            $table->foreignId('profile_transparency_id')->constrained('settings_profile_transparency')->onDelete('cascade');
            $table->foreignId('accessibility_id')->constrained('settings_accessibility')->onDelete('cascade');
            $table->foreignId('data_privacy_id')->constrained('settings_data_privacy')->onDelete('cascade');
            $table->foreignId('preferences_id')->constrained('settings_preferences')->onDelete('cascade');
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings_user');
    }
};