<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings_user', function (Blueprint $table) {
            // Optional exclusive filter on top of the default intention-based matching rules.
            // Values: null (default), 'exclusive' (relationship/friendship only users),
            //         'relationship_only', 'friendship_only', 'both_only' (for 'both' intention users)
            $table->string('connection_filter', 20)->nullable()->after('connection_type');
        });
    }

    public function down(): void
    {
        Schema::table('settings_user', function (Blueprint $table) {
            $table->dropColumn('connection_filter');
        });
    }
};
