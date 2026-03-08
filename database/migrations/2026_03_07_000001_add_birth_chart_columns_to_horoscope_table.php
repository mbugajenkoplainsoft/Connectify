<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Expands the horoscope table to persist full birth chart output from Starluck/Epoch.
 *
 * Design:
 *   - Every existing row (sign + type with no parent) remains a simple sign-type lookup.
 *   - When a full birth chart is computed, an "anchor" row is created (or updated) for
 *     the Sun placement and profile.horoscope_id points to it.
 *   - All other planetary/extended-point placements are stored as *child* rows that
 *     reference the anchor via parent_id.
 *   - Chart-level metadata (angles, aspects, house cusps, moon phase, etc.) is stored
 *     only on the anchor row.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('horoscope', function (Blueprint $table) {

            // ── Grouping ───────────────────────────────────────────────────────
            // Self-referential FK: child placement rows point to the anchor row.
            $table->unsignedBigInteger('parent_id')->nullable()->after('id');
            $table->foreign('parent_id')
                  ->references('id')->on('horoscope')
                  ->cascadeOnDelete();

            // ── Per-placement positional data ──────────────────────────────────
            // degree: position within the sign (0–29.9999°)
            $table->decimal('degree', 7, 4)->nullable()->after('ht_id');
            // longitude: full ecliptic longitude (0–359.999999°)
            $table->decimal('longitude', 10, 6)->nullable()->after('degree');
            // house_number: which house (1–12) this body occupies
            $table->tinyInteger('house_number')->unsigned()->nullable()->after('longitude');
            $table->boolean('is_retrograde')->default(false)->after('house_number');

            // ── Anchor-row flag ────────────────────────────────────────────────
            // True on the Sun-placement row that profile.horoscope_id references.
            $table->boolean('is_full_chart')->default(false)->after('is_retrograde');

            // ── Chart-level metadata (anchor rows only) ────────────────────────
            // Aspects as JSON array of {planet1, planet2, type, glyph, orb, applying}
            $table->json('aspects')->nullable()->after('is_full_chart');

            // House cusps as JSON: {1: {sign, degree, cusp}, 2: …, …, 12: …}
            $table->json('house_cusps')->nullable()->after('aspects');

            $table->string('moon_phase_name', 50)->nullable()->after('house_cusps');
            $table->decimal('moon_phase_angle', 8, 4)->nullable()->after('moon_phase_name');

            // DAY or NIGHT
            $table->string('sect', 10)->nullable()->after('moon_phase_angle');
            // e.g. PLACIDUS, WHOLE, EQUAL
            $table->string('house_system', 20)->nullable()->after('sect');

            // Birth event data
            $table->datetime('birth_datetime_utc')->nullable()->after('house_system');
            $table->string('birth_timezone', 100)->nullable()->after('birth_datetime_utc');
            $table->string('birth_location', 255)->nullable()->after('birth_timezone');

            // Geographic coordinates of birth place
            $table->decimal('birth_latitude', 10, 6)->nullable()->after('birth_location');
            $table->decimal('birth_geo_longitude', 10, 6)->nullable()->after('birth_latitude');

            // Ecliptic longitudes of the four angles
            $table->decimal('asc_longitude', 10, 6)->nullable()->after('birth_geo_longitude');
            $table->decimal('mc_longitude', 10, 6)->nullable()->after('asc_longitude');

            // Optional technical metadata returned by the API
            $table->decimal('julian_day', 15, 6)->nullable()->after('mc_longitude');
            $table->string('sidereal_time', 20)->nullable()->after('julian_day');
        });
    }

    public function down(): void
    {
        Schema::table('horoscope', function (Blueprint $table) {
            // Drop FK first; silently skip if it was never created
            try {
                $table->dropForeign(['parent_id']);
            } catch (\Throwable) {
                // constraint did not exist – nothing to drop
            }

            $table->dropColumn([
                'parent_id',
                'degree',
                'longitude',
                'house_number',
                'is_retrograde',
                'is_full_chart',
                'aspects',
                'house_cusps',
                'moon_phase_name',
                'moon_phase_angle',
                'sect',
                'house_system',
                'birth_datetime_utc',
                'birth_timezone',
                'birth_location',
                'birth_latitude',
                'birth_geo_longitude',
                'asc_longitude',
                'mc_longitude',
                'julian_day',
                'sidereal_time',
            ]);
        });
    }
};
