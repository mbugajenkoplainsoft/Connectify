<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings_user', function (Blueprint $table) {
            $table->boolean('dark_mode')->default(false)->after('user_id');
            $table->boolean('high_contrast')->default(false)->after('dark_mode');
            $table->boolean('reduce_motion')->default(false)->after('high_contrast');
            $table->string('font_size', 10)->default('md')->after('reduce_motion');
            $table->string('profile_visibility', 20)->default('public')->after('font_size');
            $table->boolean('allow_data_export')->default(true)->after('profile_visibility');
            $table->boolean('allow_profile_deactivation')->default(true)->after('allow_data_export');
            $table->boolean('allow_profile_deletion')->default(true)->after('allow_profile_deactivation');
        });

        DB::table('settings_user')->update([
            'dark_mode' => false,
            'high_contrast' => false,
            'reduce_motion' => false,
            'font_size' => 'md',
            'profile_visibility' => 'public',
            'allow_data_export' => true,
            'allow_profile_deactivation' => true,
            'allow_profile_deletion' => true,
        ]);

        $duplicateUserIds = DB::table('settings_user')
            ->select('user_id')
            ->groupBy('user_id')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('user_id');

        foreach ($duplicateUserIds as $userId) {
            $keepId = DB::table('settings_user')
                ->where('user_id', $userId)
                ->max('id');

            DB::table('settings_user')
                ->where('user_id', $userId)
                ->where('id', '!=', $keepId)
                ->delete();
        }

        Schema::table('settings_user', function (Blueprint $table) {
            $table->unique('user_id');
            $table->dropForeign(['profile_transparency_id']);
            $table->dropForeign(['accessibility_id']);
            $table->dropForeign(['data_privacy_id']);
            $table->dropForeign(['preferences_id']);
            $table->dropColumn([
                'profile_transparency_id',
                'accessibility_id',
                'data_privacy_id',
                'preferences_id',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('settings_user', function (Blueprint $table) {
            $table->foreignId('profile_transparency_id')->nullable()->after('user_id');
            $table->foreignId('accessibility_id')->nullable()->after('profile_transparency_id');
            $table->foreignId('data_privacy_id')->nullable()->after('accessibility_id');
            $table->foreignId('preferences_id')->nullable()->after('data_privacy_id');
        });

        Schema::table('settings_user', function (Blueprint $table) {
            $table->foreign('profile_transparency_id')->references('id')->on('settings_profile_transparency')->nullOnDelete();
            $table->foreign('accessibility_id')->references('id')->on('settings_accessibility')->nullOnDelete();
            $table->foreign('data_privacy_id')->references('id')->on('settings_data_privacy')->nullOnDelete();
            $table->foreign('preferences_id')->references('id')->on('settings_preferences')->nullOnDelete();
        });

        Schema::table('settings_user', function (Blueprint $table) {
            $table->dropUnique(['user_id']);
            $table->dropColumn([
                'dark_mode',
                'high_contrast',
                'reduce_motion',
                'font_size',
                'profile_visibility',
                'allow_data_export',
                'allow_profile_deactivation',
                'allow_profile_deletion',
            ]);
        });
    }
};
