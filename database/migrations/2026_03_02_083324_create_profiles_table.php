<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('username', 20)->notNull();
            $table->string('display_name', 25)->notNull();
            $table->string('biography', 100)->nullable();
            $table->datetime('birthdate')->notNull();
            $table->integer('gender')->notNull(); // Diagram shows int(11)
            $table->string('pronouns', 100)->nullable();
            $table->string('location', 100)->nullable();
            
            // Relationships
            $table->foreignId('mbti_id')->nullable()->constrained('mbti')->onDelete('set null');
            $table->foreignId('horoscope_id')->nullable()->constrained('horoscope')->onDelete('set null');
            
            // Diagram specific column
            $table->integer('interests_user_id')->notNull(); 

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};