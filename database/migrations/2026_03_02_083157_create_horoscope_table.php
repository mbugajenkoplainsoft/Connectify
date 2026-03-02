<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('horoscope', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hs_id')->constrained('horoscope_signs')->onDelete('cascade');
            $table->foreignId('ht_id')->constrained('horoscope_types')->onDelete('cascade');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('horoscope');
    }
};