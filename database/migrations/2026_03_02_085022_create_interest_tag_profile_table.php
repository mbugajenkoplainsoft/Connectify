<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // This table links Profiles and Interest Tags (Many-to-Many)
        Schema::create('interest_tag_profile', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained('profiles')->onDelete('cascade');
            $table->foreignId('interest_tag_id')->constrained('interest_tags')->onDelete('cascade');
            $table->timestamps();
            
            // Prevent duplicate interests for the same profile
            $table->unique(['profile_id', 'interest_tag_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interest_tag_profile');
    }
};