<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            // What the user is here for — visible on their profile
            $table->string('connectify_intention', 20)->default('both')->after('location');
            // Relationship seekers
            $table->boolean('is_monogamous')->nullable()->after('connectify_intention');
            $table->json('relationship_style')->nullable()->after('is_monogamous');
            // Friendship seekers
            $table->json('friendship_style')->nullable()->after('relationship_style');
        });

        Schema::table('settings_user', function (Blueprint $table) {
            // Which genders the user is interested in connecting with
            $table->json('preferred_genders')->nullable()->after('allow_profile_deletion');
            // Romantic, platonic, or both connections
            $table->string('connection_type', 20)->default('both')->after('preferred_genders');
        });
    }

    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->dropColumn([
                'connectify_intention',
                'is_monogamous',
                'relationship_style',
                'friendship_style',
            ]);
        });

        Schema::table('settings_user', function (Blueprint $table) {
            $table->dropColumn(['preferred_genders', 'connection_type']);
        });
    }
};
