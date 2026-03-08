<?php

namespace App\Helpers;

use App\Models\Horoscope;
use App\Models\HoroscopeSign;
use App\Models\HoroscopeType;
use App\Models\Profile;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Translates a normalised Starluck/Epoch birth chart array into Horoscope rows.
 *
 * Schema overview
 * ───────────────
 * Anchor row  – the Sun placement; carries all chart-level metadata.
 *               profile.horoscope_id always points here.
 *
 * Child rows  – every other placement (Moon…Pluto, extended points).
 *               parent_id → anchor row id.
 *
 * Nothing is stored in a new table; all data lives in the existing
 * horoscope / horoscope_signs / horoscope_types tables after the
 * companion migration has been run.
 */
class BirthChartMapper
{
    /**
     * Persist a full birth chart for the given profile.
     *
     * @param  Profile $profile   The authenticated user's profile.
     * @param  array   $chartData Normalised output from AstrologyService::getBirthChart().
     * @param  array   $input     Validated form input (birthdate, birthtime, birthplace, timezone).
     * @return Horoscope          The anchor (Sun placement) row.
     *
     * @throws \RuntimeException  If no Sun placement is present in the chart data.
     */
    public static function save(Profile $profile, array $chartData, array $input): Horoscope
    {
        return DB::transaction(function () use ($profile, $chartData, $input) {

            // ── Unpack normalised chart data ───────────────────────────────────
            $raw            = $chartData['_raw'] ?? [];
            $planets        = $chartData['planets'] ?? [];          // [{name,sign,degree,house,retrograde,longitude}]
            $extendedPoints = $chartData['extended_points'] ?? [];  // same shape
            $houses         = $chartData['houses'] ?? [];           // {1: {sign,degree,cusp}, …}
            $aspects        = $chartData['aspects'] ?? [];          // [{planet1,planet2,type,glyph,orb,applying}]
            $chartInfo      = $chartData['chart_info'] ?? [];

            // ── Unpack raw API fields (chart-level metadata) ───────────────────
            $rawAngles    = $raw['angles']     ?? [];
            $rawMoon      = $raw['moon_phase'] ?? [];
            $sect         = $raw['sect']        ?? null;
            $houseSystem  = $raw['house_system'] ?? 'PLACIDUS';
            $rawLocation  = $raw['location']    ?? [];

            // ── Locate the Sun placement (required for anchor row) ─────────────
            $sunPlanet = collect($planets)->firstWhere('name', 'Sun');
            if (! $sunPlanet) {
                throw new \RuntimeException('No Sun placement found in chart data – cannot persist birth chart.');
            }

            $sunSignName = $sunPlanet['sign'] ?? null;
            if (! $sunSignName || $sunSignName === '-') {
                throw new \RuntimeException("Sun placement has no valid sign – cannot persist birth chart.");
            }

            $sunSign = HoroscopeSign::firstOrCreate(['name' => $sunSignName]);
            $sunType = HoroscopeType::firstOrCreate(['name' => 'Sun']);

            // ── Build house-cusp JSON (stored on anchor row) ───────────────────
            $houseCusps = [];
            foreach ($houses as $num => $house) {
                $houseCusps[(int) $num] = [
                    'sign'   => $house['sign'] ?? null,
                    'degree' => $house['degree'] ?? null,
                    'cusp'   => $house['cusp'] ?? null,
                ];
            }

            // ── Parse birth datetime ───────────────────────────────────────────
            $birthDatetimeUtc = null;
            if (! empty($chartInfo['datetime_utc'])) {
                try {
                    $birthDatetimeUtc = Carbon::parse($chartInfo['datetime_utc'])->utc();
                } catch (\Exception) {
                    // Leave null; non-critical
                }
            }

            // ── Anchor row data ────────────────────────────────────────────────
            $anchorData = [
                'hs_id'               => $sunSign->id,
                'ht_id'               => $sunType->id,
                'degree'              => isset($sunPlanet['degree']) && is_numeric($sunPlanet['degree'])
                                            ? (float) $sunPlanet['degree'] : null,
                'longitude'           => isset($sunPlanet['longitude']) && is_numeric($sunPlanet['longitude'])
                                            ? (float) $sunPlanet['longitude'] : null,
                'house_number'        => isset($sunPlanet['house']) ? (int) $sunPlanet['house'] : null,
                'is_retrograde'       => (bool) ($sunPlanet['retrograde'] ?? false),
                'is_full_chart'       => true,
                // Chart-level fields
                'aspects'             => $aspects ?: null,
                'house_cusps'         => $houseCusps ?: null,
                'moon_phase_name'     => $rawMoon['name'] ?? null,
                'moon_phase_angle'    => isset($rawMoon['angle']) && is_numeric($rawMoon['angle'])
                                            ? (float) $rawMoon['angle'] : null,
                'sect'                => $sect,
                'house_system'        => $houseSystem,
                'birth_datetime_utc'  => $birthDatetimeUtc,
                'birth_timezone'      => $input['timezone'] ?? $chartInfo['timezone'] ?? null,
                'birth_location'      => $input['birthplace'] ?? $chartInfo['location'] ?? null,
                'birth_latitude'      => isset($rawLocation['lat']) && is_numeric($rawLocation['lat'])
                                            ? (float) $rawLocation['lat'] : null,
                'birth_geo_longitude' => isset($rawLocation['lon']) && is_numeric($rawLocation['lon'])
                                            ? (float) $rawLocation['lon'] : null,
                'asc_longitude'       => isset($rawAngles['ASC']) && is_numeric($rawAngles['ASC'])
                                            ? (float) $rawAngles['ASC'] : null,
                'mc_longitude'        => isset($rawAngles['MC']) && is_numeric($rawAngles['MC'])
                                            ? (float) $rawAngles['MC'] : null,
                'julian_day'          => isset($chartInfo['julian_day']) && is_numeric($chartInfo['julian_day'])
                                            ? (float) $chartInfo['julian_day'] : null,
                'sidereal_time'       => $chartInfo['sidereal_time'] ?? null,
            ];

            // ── Upsert anchor row ──────────────────────────────────────────────
            if ($profile->horoscope_id) {
                $anchor = Horoscope::find($profile->horoscope_id);

                if ($anchor) {
                    // Wipe stale child placements before re-writing them
                    Horoscope::where('parent_id', $anchor->id)->delete();
                    $anchor->fill($anchorData)->save();
                } else {
                    // Stale reference – create fresh anchor
                    $anchor = Horoscope::create($anchorData);
                }
            } else {
                $anchor = Horoscope::create($anchorData);
            }

            // ── Persist all other placements as children ───────────────────────
            $otherPlanets = array_filter($planets, fn($p) => ($p['name'] ?? '') !== 'Sun');
            $allPoints    = array_merge(array_values($otherPlanets), $extendedPoints);

            foreach ($allPoints as $point) {
                $signName = $point['sign'] ?? null;

                // Skip placements without a valid sign
                if (! $signName || $signName === '-') {
                    Log::debug('BirthChartMapper: skipping placement with no sign', [
                        'name' => $point['name'] ?? '?',
                    ]);
                    continue;
                }

                $sign = HoroscopeSign::firstOrCreate(['name' => $signName]);
                $type = HoroscopeType::firstOrCreate(['name' => $point['name']]);

                Horoscope::create([
                    'parent_id'    => $anchor->id,
                    'hs_id'        => $sign->id,
                    'ht_id'        => $type->id,
                    'degree'       => isset($point['degree']) && is_numeric($point['degree'])
                                        ? (float) $point['degree'] : null,
                    'longitude'    => isset($point['longitude']) && is_numeric($point['longitude'])
                                        ? (float) $point['longitude'] : null,
                    'house_number' => isset($point['house']) ? (int) $point['house'] : null,
                    'is_retrograde'=> (bool) ($point['retrograde'] ?? false),
                    'is_full_chart'=> false,
                ]);
            }

            return $anchor;
        });
    }

    /**
     * Reconstruct a normalised chartData array from a saved anchor Horoscope row.
     *
     * The resulting array has the same shape as AstrologyService::getBirthChart() so
     * it can be passed directly to BirthChartController and result.blade.php.
     */
    public static function load(Horoscope $anchor): array
    {
        // Planet names that belong in the "planets" bucket; everything else is an extended point.
        $planetNames = ['Sun', 'Moon', 'Mercury', 'Venus', 'Mars', 'Jupiter', 'Saturn', 'Uranus', 'Neptune', 'Pluto'];
        $planetOrder = array_flip($planetNames);

        $anchor->load([
            'horoscope_sign',
            'horoscope_type',
            'placements.horoscope_sign',
            'placements.horoscope_type',
        ]);

        $planets        = [];
        $extendedPoints = [];

        // Anchor row = Sun placement
        if ($anchor->horoscope_sign && $anchor->horoscope_type) {
            $planets[] = [
                'name'       => $anchor->horoscope_type->name,
                'sign'       => $anchor->horoscope_sign->name,
                'degree'     => $anchor->degree,
                'house'      => $anchor->house_number,
                'retrograde' => (bool) $anchor->is_retrograde,
                'longitude'  => $anchor->longitude,
            ];
        }

        // Child placement rows
        foreach ($anchor->placements as $row) {
            if (! $row->horoscope_sign || ! $row->horoscope_type) {
                continue;
            }

            $entry = [
                'name'       => $row->horoscope_type->name,
                'sign'       => $row->horoscope_sign->name,
                'degree'     => $row->degree,
                'house'      => $row->house_number,
                'retrograde' => (bool) $row->is_retrograde,
                'longitude'  => $row->longitude,
            ];

            if (in_array($row->horoscope_type->name, $planetNames)) {
                $planets[] = $entry;
            } else {
                $extendedPoints[] = $entry;
            }
        }

        // Sort planets in traditional order
        usort($planets, fn($a, $b) =>
            ($planetOrder[$a['name']] ?? 99) <=> ($planetOrder[$b['name']] ?? 99)
        );

        // Houses from stored JSON
        $houses = [];
        foreach ((array) ($anchor->house_cusps ?? []) as $num => $cusp) {
            $houses[(int) $num] = $cusp;
        }

        return [
            'planets'         => $planets,
            'extended_points' => $extendedPoints,
            'houses'          => $houses,
            'aspects'         => (array) ($anchor->aspects ?? []),
            'chart_info'      => [
                'location'      => $anchor->birth_location,
                'timezone'      => $anchor->birth_timezone,
                'datetime_utc'  => $anchor->birth_datetime_utc?->toIso8601String(),
                'julian_day'    => $anchor->julian_day,
                'sidereal_time' => $anchor->sidereal_time,
                'coordinates'   => [
                    'lat' => $anchor->birth_latitude,
                    'lon' => $anchor->birth_geo_longitude,
                ],
            ],
            '_raw' => [
                'angles' => [
                    'ASC' => $anchor->asc_longitude,
                    'MC'  => $anchor->mc_longitude,
                ],
                'moon_phase' => [
                    'name'  => $anchor->moon_phase_name,
                    'angle' => $anchor->moon_phase_angle,
                ],
                'sect'         => $anchor->sect,
                'house_system' => $anchor->house_system,
                'location'     => [
                    'lat' => $anchor->birth_latitude,
                    'lon' => $anchor->birth_geo_longitude,
                ],
            ],
        ];
    }
}
