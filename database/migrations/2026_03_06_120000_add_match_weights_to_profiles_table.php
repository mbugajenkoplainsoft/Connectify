<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->unsignedTinyInteger('match_weight_interests')->default(70)->after('interests_user_id');
            $table->unsignedTinyInteger('match_weight_mbti')->default(20)->after('match_weight_interests');
            $table->unsignedTinyInteger('match_weight_zodiac')->default(10)->after('match_weight_mbti');
        });
    }

    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->dropColumn([
                'match_weight_interests',
                'match_weight_mbti',
                'match_weight_zodiac',
            ]);
        });
    }
};

