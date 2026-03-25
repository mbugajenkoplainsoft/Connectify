<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('settings_user', function (Blueprint $table) {
            $table->string('locale', 5)->default('en')->after('connection_filter');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('settings_user', function (Blueprint $table) {
            $table->dropColumn('locale');
        });
    }
};
