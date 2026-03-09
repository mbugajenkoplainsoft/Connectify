<?php

namespace App\Http\Controllers;

use App\Helpers\BirthChartMapper;
use App\Models\Horoscope;
use App\Models\HoroscopeSign;
use App\Models\Profile;
use App\Services\AstrologyService;
use App\Services\MatchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class ConnectifyController extends Controller
{
    public function __construct(
        protected AstrologyService $astrologyService,
        protected MatchService $matchService,
    ) {}

    public function index(): View
    {
        return view('connectify.index');
    }

    public function matchRanking(Request $request): View
    {
        $myProfile  = Auth::user()->profile;
        $myHasChart = $myProfile?->horoscope?->is_full_chart ?? false;

        $allSigns   = HoroscopeSign::orderBy('name')->pluck('name');
        $filterSign = $request->query('sign');
        $wZodiac    = (int) $request->query('w_zodiac',     100);
        $wMbti      = (int) $request->query('w_mbti',        0);
        $wInterests = (int) $request->query('w_interests',   0);
        $wZodiac    = max(0, min(100, $wZodiac));
        $wMbti      = max(0, min(100, $wMbti));
        $wInterests = max(0, min(100, $wInterests));

        if (!$myHasChart) {
            return view('connectify.matching', [
                'myHasChart' => false,
                'allSigns'   => $allSigns,
                'filterSign' => $filterSign,
                'wZodiac'    => $wZodiac,
                'wMbti'      => $wMbti,
                'wInterests' => $wInterests,
                'ranked'     => collect(),
            ]);
        }

        $myProfile->loadMissing('mbti');

        $anchorA = Horoscope::find($myProfile->horoscope_id);
        $chartA  = BirthChartMapper::load($anchorA);

        $candidates = $this->profilesWithFullCharts(exclude: $myProfile?->id);

        if ($filterSign) {
            $candidates = $candidates->filter(
                fn ($p) => ($p->horoscope?->horoscope_sign?->name ?? '') === $filterSign
            )->values();
        }

        $ranked = $candidates->map(function (Profile $profileB) use ($chartA, $myProfile, $wZodiac, $wMbti, $wInterests) {
            $anchorB = Horoscope::find($profileB->horoscope_id);
            $chartB  = BirthChartMapper::load($anchorB);

            $cacheKey = 'synastry_' . min($myProfile->id, $profileB->id) . '_' . max($myProfile->id, $profileB->id);

            $interaspects = Cache::remember($cacheKey, 3600, function () use ($chartA, $chartB) {
                try {
                    $result = $this->astrologyService->getSynastry($chartA, $chartB);
                    return $result['interaspects'] ?? [];
                } catch (\Exception $e) {
                    return null; // null signals an API failure
                }
            });

            if ($interaspects === null) {
                return null; // skip profiles where synastry failed
            }

            $analysis       = $this->analyzeSynastry($interaspects, $myProfile, $profileB);
            $horoscopeScore = $analysis['score']; // 0-100

            // MBTI score (0-100), null when either profile has no type set
            $mbtiRaw   = $this->matchService->mbtiScore($myProfile, $profileB);
            $mbtiScore = $mbtiRaw !== null ? (int) round($mbtiRaw * 100) : null;

            // Interest similarity score (0-100)
            $interestRaw   = $this->matchService->interestScore($myProfile, $profileB);
            $interestScore = (int) round($interestRaw * 100);

            // Blend scores using the requested weights.
            // MBTI weight is zeroed if either profile has no type.
            $effectiveWZodiac    = $wZodiac;
            $effectiveWMbti      = ($mbtiScore !== null) ? $wMbti : 0;
            $effectiveWInterests = $wInterests;
            $totalW              = $effectiveWZodiac + $effectiveWMbti + $effectiveWInterests;

            $blended = $totalW === 0
                ? $horoscopeScore
                : (int) round(
                    ($horoscopeScore * $effectiveWZodiac
                        + ($mbtiScore ?? 0) * $effectiveWMbti
                        + $interestScore   * $effectiveWInterests) / $totalW
                );

            return [
                'profile'           => $profileB,
                'score'             => $blended,
                'horoscope_score'   => $horoscopeScore,
                'mbti_score'        => $mbtiScore,
                'mbti_type'         => $profileB->mbti?->type,
                'interest_score'    => $interestScore,
                'summary'           => $analysis['summary'],
                'harmonious_count'  => $analysis['harmonious_count'],
                'challenging_count' => $analysis['challenging_count'],
                'total_aspects'     => $analysis['total_aspects'],
            ];
        })
        ->filter()        // remove nulls from failed API calls
        ->sortByDesc('score')
        ->values();

        return view('connectify.matching', compact(
            'myHasChart', 'allSigns', 'filterSign', 'ranked', 'wZodiac', 'wMbti', 'wInterests'
        ));
    }

    public function viewProfile(int $id): View
    {
        $myProfile = Auth::user()->profile;
        $profile   = Profile::with([
            'mbti',
            'horoscope.horoscope_sign',
            'horoscope.horoscope_type',
            'interest_tags',
        ])->findOrFail($id);

        $myHasChart = $myProfile?->horoscope?->is_full_chart ?? false;
        $mbtiScore  = null;

        if ($myProfile) {
            $myProfile->loadMissing('mbti');
            $mbtiRaw   = $this->matchService->mbtiScore($myProfile, $profile);
            $mbtiScore = $mbtiRaw !== null ? (int) round($mbtiRaw * 100) : null;
        }

        return view('connectify.profile', compact('profile', 'myHasChart', 'mbtiScore'));
    }

    public function horoscopeMatching(): View
    {
        $myProfile  = Auth::user()->profile;
        $myHasChart = $myProfile?->horoscope?->is_full_chart ?? false;

        $profiles = $this->profilesWithFullCharts(exclude: $myProfile?->id);

        return view('connectify.horoscope-matching', compact('profiles', 'myProfile', 'myHasChart'));
    }

    public function calculateSynastry(Request $request): View
    {
        $request->validate([
            'profile_b_id' => 'required|integer|exists:profiles,id',
        ]);

        $myProfile = Auth::user()->profile;
        $profiles  = $this->profilesWithFullCharts(exclude: $myProfile?->id);
        $myHasChart = $myProfile?->horoscope?->is_full_chart ?? false;
        $selectedProfileId = (int) $request->profile_b_id;

        // Guard: logged-in user must have a full birth chart
        if (!$myHasChart) {
            return view('connectify.horoscope-matching', [
                'profiles'     => $profiles,
                'myProfile'    => $myProfile,
                'myHasChart'   => false,
                'error'        => 'You need to save a full birth chart before calculating synastry.',
                'selectedProfileId' => $selectedProfileId,
            ]);
        }

        $anchorA = Horoscope::find($myProfile->horoscope_id);
        $profileB = Profile::with(['user', 'horoscope.horoscope_sign'])->findOrFail($selectedProfileId);
        $anchorB  = Horoscope::find($profileB->horoscope_id);

        if (!$anchorB?->is_full_chart) {
            return view('connectify.horoscope-matching', [
                'profiles'     => $profiles,
                'myProfile'    => $myProfile,
                'myHasChart'   => true,
                'error'        => "The selected profile does not have a saved birth chart.",
                'selectedProfileId' => $selectedProfileId,
            ]);
        }

        $chartA = BirthChartMapper::load($anchorA);
        $chartB = BirthChartMapper::load($anchorB);

        $interaspects = [];
        $apiError     = null;

        try {
            $result       = $this->astrologyService->getSynastry($chartA, $chartB);
            $interaspects = $result['interaspects'] ?? [];
        } catch (\Exception $e) {
            $apiError = 'Could not reach the astrology service: ' . $e->getMessage();
        }

        $analysis = $this->analyzeSynastry($interaspects, $myProfile, $profileB);

        return view('connectify.horoscope-matching', compact(
            'profiles', 'myProfile', 'myHasChart',
            'profileB', 'interaspects', 'analysis',
            'selectedProfileId', 'apiError'
        ));
    }

    // ──────────────────────────────────────────────────────────────────────────

    /** Return profiles that have a saved full birth chart, excluding the given id. */
    private function profilesWithFullCharts(?int $exclude): \Illuminate\Support\Collection
    {
        return Profile::when($exclude, fn ($q) => $q->where('id', '!=', $exclude))
            ->whereNotNull('horoscope_id')
            ->with(['user', 'horoscope.horoscope_sign'])
            ->get()
            ->filter(fn ($p) => $p->horoscope?->is_full_chart)
            ->values();
    }

    /**
     * Derive a human-readable compatibility analysis from the raw interaspectsarray.
     *
     * Scoring: each major harmonious aspect adds to the base of 50;
     * each challenging aspect subtracts. Result is clamped to [0,100].
     */
    private function analyzeSynastry(array $interaspects, Profile $a, Profile $b): array
    {
        $harmoniousTypes  = ['conjunction', 'trine', 'sextile', 'quintile', 'biquintile', 'semisextile', 'tredecile', 'decile'];
        $challengingTypes = ['square', 'opposition', 'quincunx', 'semisquare', 'sesquiquadrate'];

        // Weight per aspect type toward the ±50 budget
        $weights = [
            'trine'          =>  6,
            'sextile'        =>  4,
            'conjunction'    =>  3,
            'quintile'       =>  2,
            'biquintile'     =>  2,
            'semisextile'    =>  1,
            'tredecile'      =>  1,
            'decile'         =>  1,
            'square'         => -4,
            'opposition'     => -3,
            'quincunx'       => -2,
            'semisquare'     => -1,
            'sesquiquadrate' => -1,
        ];

        // Human-readable labels & descriptions for each aspect type
        $interpretations = [
            'conjunction'    => ['label' => 'Conjunction ☌', 'description' => 'powerful union and intensity between these energies'],
            'trine'          => ['label' => 'Trine △',        'description' => 'natural harmony, ease and mutual support'],
            'sextile'        => ['label' => 'Sextile ⚹',      'description' => 'opportunity, flow and gentle compatibility'],
            'square'         => ['label' => 'Square □',        'description' => 'friction and growth through challenge'],
            'opposition'     => ['label' => 'Opposition ☍',   'description' => 'magnetic attraction with underlying tension'],
            'quincunx'       => ['label' => 'Quincunx ⚻',     'description' => 'constant adjustment and recalibration needed'],
            'semisquare'     => ['label' => 'Semisquare ∠',   'description' => 'minor but nagging irritation'],
            'sesquiquadrate' => ['label' => 'Sesquiquadrate ⚼', 'description' => 'subtle friction requiring patience'],
            'quintile'       => ['label' => 'Quintile ⬠',     'description' => 'creative synergy and shared talent'],
            'biquintile'     => ['label' => 'Biquintile ±',   'description' => 'inspired creative flow'],
            'semisextile'    => ['label' => 'Semisextile ⚺',  'description' => 'gentle overlap and mild affinity'],
            'tredecile'      => ['label' => 'Tredecile ⯑',    'description' => 'subtle special resonance'],
            'decile'         => ['label' => 'Decile ⯑',       'description' => 'minor creative gift'],
        ];

        // Key planet pairings that matter most in relationship synastry
        $keyPairs = [
            ['Sun', 'Sun'],     ['Sun', 'Moon'],    ['Moon', 'Moon'],
            ['Sun', 'Venus'],   ['Moon', 'Venus'],  ['Venus', 'Mars'],
            ['Mercury', 'Mercury'], ['Sun', 'Jupiter'], ['Moon', 'Mars'],
            ['Venus', 'Venus'], ['Mars', 'Mars'],
        ];

        $score           = 50;
        $harmoniousCount = 0;
        $challengingCount= 0;
        $keyAspects      = [];

        foreach ($interaspects as $aspect) {
            $type = $aspect['aspect'] ?? '';
            $score += $weights[$type] ?? 0;

            if (in_array($type, $harmoniousTypes))  $harmoniousCount++;
            if (in_array($type, $challengingTypes)) $challengingCount++;

            $p1 = $aspect['p1'] ?? '';
            $p2 = $aspect['p2'] ?? '';

            foreach ($keyPairs as [$ka, $kb]) {
                if (($p1 === $ka && $p2 === $kb) || ($p1 === $kb && $p2 === $ka)) {
                    $interp = $interpretations[$type] ?? null;
                    if ($interp) {
                        $keyAspects[] = [
                            'pair'          => "$p1 – $p2",
                            'aspect'        => $type,
                            'label'         => $interp['label'],
                            'description'   => $interp['description'],
                            'is_harmonious' => in_array($type, $harmoniousTypes),
                        ];
                    }
                    break;
                }
            }
        }

        $score = max(0, min(100, $score));

        [$summary, $summaryMessage] = match (true) {
            $score >= 75 => ['Highly Compatible',     'The stars strongly favor this connection. Flowing aspects create natural harmony and deep resonance between these two charts.'],
            $score >= 60 => ['Good Compatibility',    'This pairing has real potential. The synastry shows more ease than friction — a promising cosmic match.'],
            $score >= 45 => ['Neutral Chemistry',     'A balanced mix of harmony and tension. The connection can thrive with awareness and mutual effort.'],
            $score >= 30 => ['Challenging Dynamics',  'Significant friction shows up in the charts. This pairing requires conscious effort and honest communication.'],
            default      => ['Low Compatibility',     'The planetary placements create substantial tension. Very challenging energetics that demand a great deal of patience.'],
        };

        return [
            'score'            => $score,
            'summary'          => $summary,
            'summary_message'  => $summaryMessage,
            'harmonious_count' => $harmoniousCount,
            'challenging_count'=> $challengingCount,
            'key_aspects'      => $keyAspects,
            'total_aspects'    => count($interaspects),
        ];
    }
}
