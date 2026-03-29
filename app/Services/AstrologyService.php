<?php

namespace App\Services;

use enshrined\svgSanitize\Sanitizer;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class AstrologyService
{
    // Fixed: Removed trailing spaces from URL
    protected string $baseUrl = 'https://api.starluck.io';
    
    protected int $timeout = 30;
    protected int $cacheTtl = 3600; // 1 hour
    protected int $svgUseThreshold = 500;

    /**
     * Get birth chart data from the astrology API
     *
     * @param array $data Must contain: birthdate, birthtime, birthplace, timezone (optional)
     * @return array Normalized chart data
     * @throws RuntimeException if API call fails
     */
    public function getBirthChart(array $data): array
    {
        // Validate required fields
        $required = ['birthdate', 'birthtime', 'birthplace'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                throw new RuntimeException("Missing required field: {$field}");
            }
        }

        // Create cache key from validated input
        $cacheKey = 'birthchart_' . md5(serialize([
            'date' => $data['birthdate'],
            'time' => $data['birthtime'],
            'place' => $data['birthplace'],
            'tz' => $data['timezone'] ?? 'UTC',
        ]));
        
        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($data) {
            // Transform user input to API format
            $apiData = $this->transformToApiFormat($data);
            return $this->fetchFromApi($apiData, $data['birthplace']);
        });
    }

    /**
     * Transform user-friendly input (birthdate, birthtime, birthplace) 
     * into API format (datetime_local, location as lat/lon)
     */
    private function transformToApiFormat(array $data): array
    {
        // Combine date and time into ISO format: YYYY-MM-DD HH:MM
        $datetime_local = $data['birthdate'] . ' ' . substr($data['birthtime'], 0, 5);
        
        // Geocode the birthplace to get lat/lon
        $geoData = $this->geocodeLocation($data['birthplace']);
        
        if (!$geoData) {
            throw new RuntimeException("Could not geocode birth place: {$data['birthplace']}");
        }

        return [
            'datetime_local' => $datetime_local,
            'timezone' => $data['timezone'] ?? 'UTC',
            'location' => [
                'lat' => $geoData['latitude'],
                'lon' => $geoData['longitude'],
                'elevation_m' => 0,
            ],
            'house_system' => 'PLACIDUS', // More accurate than WHOLE for most locations
        ];
    }

    /**
     * Internal method to fetch from API with proper error handling
     */
    protected function fetchFromApi(array $data, ?string $birthplace = null): array
    {
        $endpoint = config('services.api.endpoint') ?? $this->baseUrl;
        $token = config('services.api.token');
        $requestFingerprint = $this->fingerprintContext($data);

        if (empty($endpoint)) {
            Log::error('AstrologyService: API endpoint is not configured');
            throw new \RuntimeException('API endpoint not configured');
        }

        // Ensure we call the natal endpoint when a base API URL is provided
        if (!str_ends_with($endpoint, '/natal')) {
            $endpoint = rtrim($endpoint, '/') . '/natal';
        }

        $request = Http::withHeaders([
            'Accept' => 'application/json',
        ])
        ->withOptions([
            'verify' => config('app.env') === 'production',
        ])
        ->timeout($this->timeout);

        if (!empty($token)) {
            $request = $request->withHeaders(['Authorization' => 'Bearer ' . $token]);
        }

        Log::info('AstrologyService: POSTing to endpoint', [
            'endpoint' => $endpoint,
            'request_fingerprint' => $requestFingerprint,
        ]);

        try {
            $response = $request->post($endpoint, $data);
        } catch (\Throwable $e) {
            Log::error('API request threw an exception', [
                'endpoint' => $endpoint,
                'request_fingerprint' => $requestFingerprint,
                'exception' => $e::class,
            ]);

            throw new RuntimeException('Failed to fetch data from external API', 0, $e);
        }

        if ($response->failed()) {
            Log::error('API request failed', [
                'status' => $response->status(),
                'endpoint' => $endpoint,
                'request_fingerprint' => $requestFingerprint,
            ]);
            
            throw new \RuntimeException('Failed to fetch data from external API');
        }

        $apiResponse = $response->json() ?? [];
        
        // Normalize the API response to a consistent structure for views
        return $this->normalizeApiResponse($apiResponse, $birthplace);
    }

    /**
     * Normalize API response to ensure consistent structure for views
     */
    protected function normalizeApiResponse(array $raw, ?string $birthplace = null): array
    {
        return [
            // Core chart data
            'planets' => $this->extractPlanets($raw),
            'extended_points' => $this->extractExtendedPoints($raw),
            'houses' => $this->extractHouses($raw),
            'aspects' => $this->extractAspects($raw),
            
            // Chart metadata
            'chart_info' => [
                'location' => $birthplace ?? $raw['location'] ?? $raw['birth_place'] ?? null,
                'coordinates' => $raw['coordinates'] ?? null,
                'datetime_utc' => $raw['datetime_utc'] ?? null,
                'timezone' => $raw['timezone'] ?? 'UTC',
                'julian_day' => $raw['julian_day'] ?? null,
                'sidereal_time' => $raw['sidereal_time'] ?? null,
            ],
            
            // Raw data for debugging/extensibility
            '_raw' => $raw,
        ];
    }

    protected function extractPlanets(array $raw): array
    {
        $planets = $raw['planets'] ?? $raw['bodies'] ?? $raw['positions'] ?? [];
        
        // Core planets to keep (exclude extended points)
        $corePlanets = ['Sun', 'Moon', 'Mercury', 'Venus', 'Mars', 'Jupiter', 'Saturn', 'Uranus', 'Neptune', 'Pluto', 'Chiron'];
        
        // Starluck API returns planets as Dict[str, PlanetPosition]
        // where each planet has: lon, sign, deg, house, retro
        $normalized = [];
        foreach ($planets as $name => $planet) {
            // Handle both string keys (planet names) and numeric keys (indices)
            $planetName = is_string($name) ? $name : ($planet['name'] ?? $planet['planet'] ?? "Object $name");
            
            // Only include core planets here
            if (in_array($planetName, $corePlanets)) {
                $normalized[] = [
                    'name' => $planetName,
                    'sign' => $planet['sign'] ?? '-',
                    'degree' => is_numeric($planet['deg'] ?? $planet['degree'] ?? null)
                        ? round((float)($planet['deg'] ?? $planet['degree']), 2)
                        : ($planet['deg'] ?? $planet['degree'] ?? null),
                    'house' => $planet['house'] ?? null,
                    'retrograde' => $planet['retro'] ?? $planet['is_retrograde'] ?? false,
                    'longitude' => is_numeric($planet['lon'] ?? $planet['longitude'] ?? null)
                        ? round((float)($planet['lon'] ?? $planet['longitude']), 2)
                        : null,
                ];
            }
        }
        return $normalized;
    }

    /**
     * Extract extended points: Lilith, North Node, etc.
     */
    protected function extractExtendedPoints(array $raw): array
    {
        // First check if the API returns extended_points as a separate field (new format)
        if (isset($raw['extended_points']) && is_array($raw['extended_points'])) {
            $normalized = [];
            foreach ($raw['extended_points'] as $name => $point) {
                // The API returns extended_points as Dict[str, PlanetPosition]
                $normalized[] = [
                    'name' => $name,
                    'sign' => $point['sign'] ?? '-',
                    'degree' => is_numeric($point['deg'] ?? $point['degree'] ?? null)
                        ? round((float)($point['deg'] ?? $point['degree']), 2)
                        : ($point['deg'] ?? $point['degree'] ?? null),
                    'house' => $point['house'] ?? null,
                    'retrograde' => $point['retro'] ?? $point['is_retrograde'] ?? false,
                    'longitude' => is_numeric($point['lon'] ?? $point['longitude'] ?? null)
                        ? round((float)($point['lon'] ?? $point['longitude']), 2)
                        : null,
                ];
            }
            return $normalized;
        }
        
        // Fallback: look for extended points mixed in with planets
        $planets = $raw['planets'] ?? $raw['bodies'] ?? $raw['positions'] ?? [];
        
        // Map of possible API names to standard display names
        $extendedPointsMap = [
            'Lilith' => 'Lilith',
            'Black Moon Lilith' => 'Lilith',
            'Black Moon' => 'Lilith',
            'Lilith (BML)' => 'Lilith',
            'North Node' => 'N Node',
            'N Node' => 'N Node',
            'Lunar Node' => 'N Node',
            'Mean Node' => 'N Node',
            'True Node' => 'N Node',
            'Lunar North Node' => 'N Node',
            'South Node' => 'S Node',
            'Chiron' => 'Chiron',
            'Pars Fortuna' => 'Pars Fortuna',
            'Part of Fortune' => 'Pars Fortuna',
        ];
        
        $normalized = [];
        foreach ($planets as $name => $planet) {
            // Handle both string keys (planet names) and numeric keys (indices)
            $planetName = is_string($name) ? $name : ($planet['name'] ?? $planet['planet'] ?? "Object $name");
            
            // Check if this is an extended point
            if (isset($extendedPointsMap[$planetName])) {
                $displayName = $extendedPointsMap[$planetName];
                
                // Only add if not already added (in case multiple aliases exist)
                if (!collect($normalized)->firstWhere('name', $displayName)) {
                    $normalized[] = [
                        'name' => $displayName,
                        'sign' => $planet['sign'] ?? '-',
                        'degree' => is_numeric($planet['deg'] ?? $planet['degree'] ?? null)
                            ? round((float)($planet['deg'] ?? $planet['degree']), 2)
                            : ($planet['deg'] ?? $planet['degree'] ?? null),
                        'house' => $planet['house'] ?? null,
                        'retrograde' => $planet['retro'] ?? $planet['is_retrograde'] ?? false,
                        'longitude' => is_numeric($planet['lon'] ?? $planet['longitude'] ?? null)
                            ? round((float)($planet['lon'] ?? $planet['longitude']), 2)
                            : null,
                    ];
                }
            }
        }
        return $normalized;
    }

    protected function extractHouses(array $raw): array
    {
        $houses = $raw['houses'] ?? $raw['cusps'] ?? [];
        
        // Return as associative array: house_number => {sign, degree, cusp}
        // Handle both simple list of floats (from Starluck API) and complex objects
        $normalized = [];
        
        foreach ($houses as $index => $house) {
            $houseNum = (int)$index + 1; // Houses are 0-indexed, convert to 1-12
            
            // If house is a simple float (cusp in degrees ecliptic longitude)
            if (is_numeric($house)) {
                $cusp = (float)$house;
                // Normalize to 0-360 range
                $normalized_cusp = fmod($cusp, 360);
                if ($normalized_cusp < 0) $normalized_cusp += 360;
                
                // Calculate degree within sign (0-30°)
                $degree_in_sign = fmod($normalized_cusp, 30);
                
                $normalized[$houseNum] = [
                    'sign' => $this->degreesToSign($normalized_cusp),
                    'degree' => round($degree_in_sign, 2), // Degree within sign (0-30°)
                    'cusp' => round($normalized_cusp, 2),
                ];
            } 
            // If house is an object/array with properties
            elseif (is_array($house)) {
                $cusp = $house['cusp'] ?? $house['longitude'] ?? $house['degree'] ?? 0;
                $normalized_cusp = fmod((float)$cusp, 360);
                if ($normalized_cusp < 0) $normalized_cusp += 360;
                
                $normalized[$houseNum] = [
                    'sign' => $house['sign'] ?? $house['zodiac'] ?? $this->degreesToSign($normalized_cusp),
                    'degree' => is_numeric($house['degree'] ?? null) 
                        ? round((float)$house['degree'], 2) 
                        : round(fmod($normalized_cusp, 30), 2),
                    'cusp' => is_numeric($cusp) ? round($normalized_cusp, 2) : null,
                ];
            }
        }
        return $normalized;
    }

    /**
     * Convert ecliptic longitude (0-360) to zodiac sign name
     */
    private function degreesToSign(float $degrees): string
    {
        $signs = ['Aries', 'Taurus', 'Gemini', 'Cancer', 'Leo', 'Virgo', 
                  'Libra', 'Scorpio', 'Sagittarius', 'Capricorn', 'Aquarius', 'Pisces'];
        $normalized = fmod($degrees, 360);
        if ($normalized < 0) $normalized += 360;
        $signIndex = (int)($normalized / 30);
        return $signs[$signIndex] ?? '-';
    }

    protected function extractAspects(array $raw): array
    {
        $aspects = $raw['aspects'] ?? $raw['major_aspects'] ?? [];
        
        // Starluck API returns aspects with: p1, p2, aspect, glyph, orb, off
        return array_map(function($aspect) {
            return [
                'planet1' => $aspect['p1'] ?? $aspect['planet1'] ?? $aspect['body1'] ?? '-',
                'planet2' => $aspect['p2'] ?? $aspect['planet2'] ?? $aspect['body2'] ?? '-',
                'type' => $aspect['aspect'] ?? $aspect['type'] ?? '-',
                'glyph' => $aspect['glyph'] ?? $aspect['symbol'] ?? '',
                'orb' => is_numeric($aspect['orb'] ?? null) 
                    ? round((float)$aspect['orb'], 2) 
                    : ($aspect['orb'] ?? null),
                'applying' => $aspect['applying'] ?? ($aspect['off'] ?? null),
            ];
        }, is_array($aspects) ? $aspects : []);
    }

    /**
     * Calculate synastry (inter-chart) aspects between two birth charts.
     *
     * @param  array  $chartDataA  Normalised chart from BirthChartMapper::load() or getBirthChart()
     * @param  array  $chartDataB  Same format for the second person
     * @return array{interaspects: array<array{p1:string,p2:string,aspect:string,glyph:string,orb:float,off:float}>}
     * @throws RuntimeException
     */
    public function getSynastry(array $chartDataA, array $chartDataB): array
    {
        $endpoint = $this->resolvePath('/synastry');
        $token    = config('services.api.token');

        $request = Http::withHeaders(['Accept' => 'application/json'])
            ->withOptions(['verify' => config('app.env') === 'production'])
            ->timeout($this->timeout);

        if (!empty($token)) {
            $request = $request->withHeaders(['Authorization' => 'Bearer ' . $token]);
        }

        $payload = [
            'chart_a' => $this->buildSynastryChartPayload($chartDataA),
            'chart_b' => $this->buildSynastryChartPayload($chartDataB),
        ];
        $requestFingerprint = $this->fingerprintContext($payload);

        Log::info('AstrologyService: POST /synastry', [
            'endpoint' => $endpoint,
            'request_fingerprint' => $requestFingerprint,
        ]);

        try {
            $response = $request->post($endpoint, $payload);
        } catch (\Throwable $e) {
            Log::error('AstrologyService: synastry request threw an exception', [
                'endpoint' => $endpoint,
                'request_fingerprint' => $requestFingerprint,
                'exception' => $e::class,
            ]);

            throw new RuntimeException('Synastry API call failed', 0, $e);
        }

        if ($response->failed()) {
            Log::error('AstrologyService: synastry request failed', [
                'status'   => $response->status(),
                'endpoint' => $endpoint,
                'request_fingerprint' => $requestFingerprint,
            ]);
            throw new RuntimeException('Synastry API call failed (HTTP ' . $response->status() . ')');
        }

        $data = $response->json() ?? [];

        return [
            'interaspects' => $data['interaspects'] ?? [],
        ];
    }

    /**
     * Convert a normalised chartData array into the planet dict format the Starluck API expects:
     *   { "Sun": { "lon": 123.45, "sign": "Aries", "deg": 3.45, "house": 1, "retro": false }, … }
     */
    private function buildSynastryChartPayload(array $chartData): array
    {
        return [
            'planets' => $this->buildPointPayload(array_merge(
                $chartData['planets'] ?? [],
                $chartData['extended_points'] ?? []
            )),
        ];
    }

    /**
     * Resolve a Starluck API path relative to the configured base URL.
     * Strips any known action suffix from the configured endpoint first.
     *   e.g. "http://localhost:8001/api/v1" + "/synastry" -> "http://localhost:8001/api/v1/synastry"
     *        "http://localhost:8001/api/v1/natal" + "/synastry" -> "http://localhost:8001/api/v1/synastry"
     */
    private function resolvePath(string $path): string
    {
        $base = rtrim(config('services.api.endpoint') ?? $this->baseUrl, '/');
        // Strip any previously appended endpoint action
        $base = preg_replace('#/(natal|synastry|svg|biwheel|composite|report|forecast)$#', '', $base);
        return $base . $path;
    }

    /**
     * Get SVG chart wheel visualization from Starluck API
     */
    public function getSvgChartWheel(array $chartData): ?string
    {
        try {
            $endpoint = config('services.api.endpoint') ?? $this->baseUrl;
            $token = config('services.api.token');

            if (!str_ends_with($endpoint, '/svg')) {
                $endpoint = rtrim($endpoint, '/') . '/svg';
            }

            $payload = [
                'chart_data' => $this->buildSvgChartPayload($chartData),
                'size' => 900,
                'show_aspects' => true,
            ];

            $request = Http::withHeaders(['Accept' => 'application/json'])
                ->timeout($this->timeout);

            if (!empty($token)) {
                $request = $request->withHeaders(['Authorization' => 'Bearer ' . $token]);
            }

            $response = $request->post($endpoint, $payload);

            if ($response->successful()) {
                $data = $response->json();
                $svg = $data['svg_content'] ?? $data['svg'] ?? null;

                return is_string($svg) ? $this->sanitizeSvg($svg) : null;
            }
        } catch (\Exception $e) {
            Log::warning('Failed to fetch SVG chart wheel', ['error' => $e->getMessage()]);
        }
        return null;
    }

    private function buildSvgChartPayload(array $chartData): array
    {
        $rawChartData = is_array($chartData['_raw'] ?? null) ? $chartData['_raw'] : [];
        $chartInfo = is_array($chartData['chart_info'] ?? null) ? $chartData['chart_info'] : [];
        $coordinates = is_array($chartInfo['coordinates'] ?? null) ? $chartInfo['coordinates'] : [];
        $rawAngles = is_array($rawChartData['angles'] ?? null) ? $rawChartData['angles'] : [];
        $asc = isset($rawAngles['ASC']) && is_numeric($rawAngles['ASC'])
            ? $this->normalizeEclipticDegrees((float) $rawAngles['ASC'])
            : null;
        $mc = isset($rawAngles['MC']) && is_numeric($rawAngles['MC'])
            ? $this->normalizeEclipticDegrees((float) $rawAngles['MC'])
            : null;

        $normalizedChartData = [
            'datetime_utc' => $chartInfo['datetime_utc'] ?? null,
            'location' => array_filter([
                'lat' => isset($coordinates['lat']) && is_numeric($coordinates['lat']) ? (float) $coordinates['lat'] : null,
                'lon' => isset($coordinates['lon']) && is_numeric($coordinates['lon']) ? (float) $coordinates['lon'] : null,
                'tz' => $chartInfo['timezone'] ?? ($rawChartData['location']['tz'] ?? null),
            ], static fn ($value) => $value !== null),
            'angles' => array_filter([
                'ASC' => $asc,
                'DS' => $asc !== null ? $this->normalizeEclipticDegrees($asc + 180.0) : null,
                'MC' => $mc,
                'IC' => $mc !== null ? $this->normalizeEclipticDegrees($mc + 180.0) : null,
            ], static fn ($value) => $value !== null),
            'houses' => $this->buildSvgHousePayload($chartData['houses'] ?? []),
            'house_system' => $rawChartData['house_system'] ?? 'PLACIDUS',
            'planets' => $this->buildPointPayload($chartData['planets'] ?? []),
            'extended_points' => $this->buildPointPayload($chartData['extended_points'] ?? []),
            'aspects' => $this->buildSvgAspectPayload($chartData['aspects'] ?? [], $rawChartData['aspects'] ?? null),
            'moon_phase' => array_filter([
                'name' => $rawChartData['moon_phase']['name'] ?? null,
                'angle' => isset($rawChartData['moon_phase']['angle']) && is_numeric($rawChartData['moon_phase']['angle'])
                    ? (float) $rawChartData['moon_phase']['angle']
                    : null,
            ], static fn ($value) => $value !== null),
            'sect' => $rawChartData['sect'] ?? 'DAY',
        ];

        return array_replace_recursive($normalizedChartData, $rawChartData);
    }

    private function buildPointPayload(array $points): array
    {
        $payload = [];

        foreach ($points as $point) {
            if (empty($point['name']) || !isset($point['longitude']) || !is_numeric($point['longitude'])) {
                continue;
            }

            $payload[$point['name']] = [
                'lon' => (float) $point['longitude'],
                'sign' => $point['sign'] ?? '',
                'deg' => (float) ($point['degree'] ?? 0),
                'house' => (int) ($point['house'] ?? 1),
                'retro' => (bool) ($point['retrograde'] ?? false),
            ];
        }

        return $payload;
    }

    private function buildSvgHousePayload(array $houses): array
    {
        if ($houses === []) {
            return [];
        }

        ksort($houses);

        $payload = [];
        foreach ($houses as $house) {
            $cusp = is_array($house) ? ($house['cusp'] ?? $house['longitude'] ?? null) : $house;

            if (is_numeric($cusp)) {
                $payload[] = round((float) $cusp, 2);
            }
        }

        return $payload;
    }

    private function buildSvgAspectPayload(array $aspects, mixed $rawAspects): array
    {
        if (is_array($rawAspects) && $rawAspects !== []) {
            return $rawAspects;
        }

        return array_values(array_filter(array_map(function ($aspect) {
            if (!is_array($aspect)) {
                return null;
            }

            $planetA = $aspect['p1'] ?? $aspect['planet1'] ?? null;
            $planetB = $aspect['p2'] ?? $aspect['planet2'] ?? null;
            $type = $aspect['aspect'] ?? $aspect['type'] ?? null;

            if (!$planetA || !$planetB || !$type) {
                return null;
            }

            return [
                'p1' => $planetA,
                'p2' => $planetB,
                'aspect' => $type,
                'glyph' => $aspect['glyph'] ?? '',
                'orb' => isset($aspect['orb']) && is_numeric($aspect['orb']) ? (float) $aspect['orb'] : 0.0,
                'off' => isset($aspect['off']) && is_numeric($aspect['off'])
                    ? (float) $aspect['off']
                    : (isset($aspect['applying']) && is_numeric($aspect['applying']) ? (float) $aspect['applying'] : 0.0),
            ];
        }, $aspects)));
    }

    private function normalizeEclipticDegrees(float $degrees): float
    {
        $normalized = fmod($degrees, 360.0);

        if ($normalized < 0) {
            $normalized += 360.0;
        }

        return round($normalized, 6);
    }

    private function sanitizeSvg(string $svg): ?string
    {
        $sanitizer = new Sanitizer();
        $sanitizer->removeRemoteReferences(true);
        $sanitizer->removeXMLTag(true);
        $sanitizer->useThreshold($this->svgUseThreshold);

        $cleanSvg = $sanitizer->sanitize($svg);

        if (!is_string($cleanSvg) || trim($cleanSvg) === '' || !preg_match('/^\s*<svg\b/i', $cleanSvg)) {
            Log::warning('SVG chart wheel rejected during sanitization', [
                'issue_count' => count($sanitizer->getXmlIssues()),
            ]);

            return null;
        }

        if ($this->containsUnsafeSvgMarkup($cleanSvg)) {
            Log::warning('SVG chart wheel rejected after sanitization due to unsafe markup');

            return null;
        }

        return $cleanSvg;
    }

    private function containsUnsafeSvgMarkup(string $svg): bool
    {
        $unsafePatterns = [
            '/<\s*script\b/i',
            '/<\s*foreignObject\b/i',
            '/<\s*(iframe|object|embed|audio|video)\b/i',
            '/\son[a-z]+\s*=/i',
            '/javascript\s*:/i',
        ];

        foreach ($unsafePatterns as $pattern) {
            if (preg_match($pattern, $svg) === 1) {
                return true;
            }
        }

        return false;
    }

    private function fingerprintContext(array|string|null $context): string
    {
        $serialized = match (true) {
            is_array($context) => json_encode($this->sortContextKeys($context), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            $context === null => 'null',
            default => (string) $context,
        };

        return substr(hash('sha256', $serialized ?: 'empty'), 0, 16);
    }

    private function sortContextKeys(array $context): array
    {
        foreach ($context as $key => $value) {
            if (is_array($value)) {
                $context[$key] = $this->sortContextKeys($value);
            }
        }

        ksort($context);

        return $context;
    }

    /**
     * Calculate element distribution (Fire, Earth, Air, Water)
     * Can include both planets and extended points
     */
    public function calculateElementDistribution(array $planets, array $extendedPoints = []): array
    {
        $elementMap = [
            'Aries' => 'Fire', 'Leo' => 'Fire', 'Sagittarius' => 'Fire',
            'Taurus' => 'Earth', 'Virgo' => 'Earth', 'Capricorn' => 'Earth',
            'Gemini' => 'Air', 'Libra' => 'Air', 'Aquarius' => 'Air',
            'Cancer' => 'Water', 'Scorpio' => 'Water', 'Pisces' => 'Water',
        ];

        $distribution = ['Fire' => 0, 'Earth' => 0, 'Air' => 0, 'Water' => 0];
        
        // Include both core planets and extended points
        $allPoints = array_merge($planets, $extendedPoints);

        foreach ($allPoints as $planet) {
            $sign = $planet['sign'] ?? null;
            if ($sign && isset($elementMap[$sign])) {
                $distribution[$elementMap[$sign]]++;
            }
        }

        return $distribution;
    }

    /**
     * Calculate modality distribution (Cardinal, Fixed, Mutable)
     * Can include both planets and extended points
     */
    public function calculateModalityDistribution(array $planets, array $extendedPoints = []): array
    {
        $modalityMap = [
            'Aries' => 'Cardinal', 'Cancer' => 'Cardinal', 'Libra' => 'Cardinal', 'Capricorn' => 'Cardinal',
            'Taurus' => 'Fixed', 'Leo' => 'Fixed', 'Scorpio' => 'Fixed', 'Aquarius' => 'Fixed',
            'Gemini' => 'Mutable', 'Virgo' => 'Mutable', 'Sagittarius' => 'Mutable', 'Pisces' => 'Mutable',
        ];

        $distribution = ['Cardinal' => 0, 'Fixed' => 0, 'Mutable' => 0];
        
        // Include both core planets and extended points
        $allPoints = array_merge($planets, $extendedPoints);

        foreach ($allPoints as $planet) {
            $sign = $planet['sign'] ?? null;
            if ($sign && isset($modalityMap[$sign])) {
                $distribution[$modalityMap[$sign]]++;
            }
        }

        return $distribution;
    }

    /**
     * Get gender distribution (Masculine/Feminine) by sign
     * Can include both planets and extended points
     */
    public function calculateGenderDistribution(array $planets, array $extendedPoints = []): array
    {
        $masculineSigns = ['Aries', 'Gemini', 'Leo', 'Libra', 'Sagittarius', 'Aquarius'];
        $distribution = ['Masculine' => 0, 'Feminine' => 0];
        
        // Include both core planets and extended points
        $allPoints = array_merge($planets, $extendedPoints);

        foreach ($allPoints as $planet) {
            $sign = $planet['sign'] ?? null;
            if ($sign) {
                if (in_array($sign, $masculineSigns)) {
                    $distribution['Masculine']++;
                } else {
                    $distribution['Feminine']++;
                }
            }
        }

        return $distribution;
    }

    /**
     * Optional: Geocode location to coordinates if API requires them
     * Uses a configurable geocoding provider, defaulting to Nominatim.
     */
    public function geocodeLocation(string $location): ?array
    {
        $provider = $this->geocodingProvider();
        $searchUrl = $this->geocodingSearchUrl();

        if (in_array($provider, ['disabled', 'none'], true) || empty($searchUrl)) {
            return null;
        }

        $cacheKey = 'geocode_' . md5(json_encode([
            'provider' => $provider,
            'search_url' => $searchUrl,
            'location' => $location,
            'contact_email' => $this->geocodingConfig('contact_email'),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return Cache::remember($cacheKey, (int) $this->geocodingConfig('cache_ttl', 86400), function () use ($location, $provider, $searchUrl) {
            try {
                if ($provider !== 'nominatim') {
                    throw new RuntimeException("Unsupported geocoder provider: {$provider}");
                }

                $response = Http::timeout((float) $this->geocodingConfig('timeout', 10))
                    ->acceptJson()
                    ->withUserAgent((string) $this->geocodingConfig('user_agent', config('app.name', 'Connectify').' geocoder/1.0'))
                    ->get($searchUrl, $this->geocodingQuery($location));

                if ($response->successful() && !empty($response->json()[0])) {
                    $result = $response->json()[0];

                    return [
                        'latitude' => (float) $result['lat'],
                        'longitude' => (float) $result['lon'],
                        'display_name' => $result['display_name'] ?? $location,
                    ];
                }

                return null;
            } catch (\Exception $e) {
                Log::warning('Geocoding failed', [
                    'location_hash' => $this->fingerprintContext($location),
                    'exception' => $e::class,
                ]);
                return null;
            }
        });
    }

    private function geocodingProvider(): string
    {
        return strtolower((string) $this->geocodingConfig('provider', 'nominatim'));
    }

    private function geocodingSearchUrl(): ?string
    {
        $baseUrl = rtrim((string) $this->geocodingConfig('base_url', ''), '/');

        if ($baseUrl === '') {
            return null;
        }

        $searchPath = '/'.ltrim((string) $this->geocodingConfig('search_path', '/search'), '/');

        return $baseUrl.$searchPath;
    }

    private function geocodingQuery(string $location): array
    {
        $query = [
            'q' => $location,
            'format' => 'json',
            'limit' => 1,
            'addressdetails' => 0,
        ];

        $contactEmail = $this->geocodingConfig('contact_email');

        if (is_string($contactEmail) && trim($contactEmail) !== '') {
            $query['email'] = trim($contactEmail);
        }

        return $query;
    }

    private function geocodingConfig(string $key, mixed $default = null): mixed
    {
        return config("services.geocoding.{$key}", $default);
    }
}
