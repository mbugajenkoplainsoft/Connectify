<?php

namespace App\Http\Controllers;

use App\Helpers\BirthChartMapper;
use App\Models\Horoscope;
use App\Models\HoroscopeSign;
use App\Models\InterestTag;
use App\Models\Matching;
use App\Models\Profile;
use App\Services\AstrologyService;
use App\Services\MatchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ConnectifyController extends Controller
{
    public function __construct(
        protected AstrologyService $astrologyService,
        protected MatchService $matchService,
    ) {}

    public function index(): View
    {
        $waitingCount = Matching::where('user_id_2', Auth::id())
            ->where('status', Matching::STATUS_PENDING)
            ->count();

        return view('connectify.index', compact('waitingCount'));
    }

    public function matchRanking(Request $request): View
    {
        $myProfile  = Auth::user()->profile;

        if ($myProfile) {
            $myProfile->loadMissing(['mbti', 'interest_tags']);
        }

        $myHasChart = $myProfile?->horoscope?->is_full_chart ?? false;
        $myHasMbti  = filled($myProfile?->mbti?->type);
        [
            'w_zodiac' => $defaultWZodiac,
            'w_mbti' => $defaultWMbti,
            'w_interests' => $defaultWInterests,
        ] = $this->defaultMatchWeights($myHasChart, $myHasMbti);

        $allSigns   = HoroscopeSign::orderBy('name')->pluck('name');
        $filterSign = $myHasChart ? $request->query('sign') : null;
        $minMatch   = (int) $request->query('min_match', 70);
        $wZodiac    = $myHasChart ? (int) $request->query('w_zodiac', $defaultWZodiac) : 0;
        $wMbti      = $myHasMbti ? (int) $request->query('w_mbti', $defaultWMbti) : 0;
        $wInterests = (int) $request->query('w_interests', $defaultWInterests);
        $minMatch   = max(0, min(100, $minMatch));
        $wZodiac    = max(0, min(100, $wZodiac));
        $wMbti      = max(0, min(100, $wMbti));
        $wInterests = max(0, min(100, $wInterests));

        if (!$myHasMbti) {
            $wMbti = 0;
        }

        if (!$myHasChart && !$myHasMbti && $wInterests === 0) {
            $wInterests = 100;
        }

        $chartA = null;
        if ($myHasChart && $myProfile?->horoscope?->is_full_chart) {
            $chartA = BirthChartMapper::load($myProfile->horoscope);
        }

        // Exclude profiles that have a pending request to the current user (they live in the Waiting Area)
        $waitingAreaUserIds = Matching::where('user_id_2', Auth::id())
            ->where('status', Matching::STATUS_PENDING)
            ->pluck('user_id_1');

        $candidates = $myHasChart
            ? $this->profilesWithFullCharts(exclude: $myProfile?->id)
            : $this->profilesForMatching(exclude: $myProfile?->id);

        $candidates = $this->filterProfilesVisibleToViewer($candidates, Auth::user());
        $candidates = $this->filterByConnectionIntent($candidates, Auth::user());

        if ($waitingAreaUserIds->isNotEmpty()) {
            $candidates = $candidates->filter(
                fn ($p) => !$waitingAreaUserIds->contains($p->user_id)
            )->values();
        }

        if ($filterSign) {
            $candidates = $candidates->filter(
                fn ($p) => ($p->horoscope?->horoscope_sign?->name ?? '') === $filterSign
            )->values();
        }

        $ranked = $candidates->map(function (Profile $profileB) use ($chartA, $myProfile, $myHasChart, $wZodiac, $wMbti, $wInterests) {
            $horoscopeScore   = null;
            $harmoniousCount  = 0;
            $challengingCount = 0;
            $totalAspects     = 0;
            $summary          = null;

            if ($myHasChart && $chartA && $profileB->horoscope?->is_full_chart) {
                $chartB = BirthChartMapper::load($profileB->horoscope);

                if (!$chartB) {
                    return null;
                }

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

                $analysis         = $this->analyzeSynastry($interaspects, $myProfile, $profileB);
                $horoscopeScore   = $analysis['score'];
                $summary          = $analysis['summary'];
                $harmoniousCount  = $analysis['harmonious_count'];
                $challengingCount = $analysis['challenging_count'];
                $totalAspects     = $analysis['total_aspects'];
            }

            // MBTI score (0-100), null when either profile has no type set
            $mbtiRaw   = $this->matchService->mbtiScore($myProfile, $profileB);
            $mbtiScore = $mbtiRaw !== null ? (int) round($mbtiRaw * 100) : null;

            $interestBreakdown = $this->matchService->interestBreakdown($myProfile, $profileB);
            $interestScore = (int) round($interestBreakdown['interest_score'] * 100);

            // Blend scores using the requested weights.
            // MBTI weight is zeroed if either profile has no type.
            $effectiveWZodiac    = ($horoscopeScore !== null) ? $wZodiac : 0;
            $effectiveWMbti      = ($mbtiScore !== null) ? $wMbti : 0;
            $effectiveWInterests = $wInterests;
            $totalW              = $effectiveWZodiac + $effectiveWMbti + $effectiveWInterests;

            $blended = $totalW === 0
                ? max($interestScore, $mbtiScore ?? 0, $horoscopeScore ?? 0)
                : (int) round(
                    ((($horoscopeScore ?? 0) * $effectiveWZodiac)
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
                'interest_breakdown'=> $interestBreakdown,
                'summary'           => $summary,
                'harmonious_count'  => $harmoniousCount,
                'challenging_count' => $challengingCount,
                'total_aspects'     => $totalAspects,
            ];
        })
        ->filter()        // remove nulls from failed API calls
        // Never show 0% matches and apply the user-defined minimum threshold.
        ->filter(fn (array $entry) => $entry['score'] > 0 && $entry['score'] >= $minMatch)
        ->sortByDesc('score')
        ->values();

        return view('connectify.matching', compact(
            'myHasChart', 'myHasMbti', 'allSigns', 'filterSign', 'ranked', 'minMatch', 'wZodiac', 'wMbti', 'wInterests',
            'defaultWZodiac', 'defaultWMbti', 'defaultWInterests'
        ));
    }

    public function viewProfile(int $id): View
    {
        $myProfile = Auth::user()->profile;
        $myUserId  = Auth::id();
        $profile   = Profile::with([
            ...$this->publicProfileRelations(),
        ])->findOrFail($id);
        $hasVisibilityRelationship = false;
        $isPrivatePreview = false;

        $myHasChart = $myProfile?->horoscope?->is_full_chart ?? false;
        $mbtiScore  = null;
        $interestBreakdown = null;

        if ($myProfile) {
            $myProfile->loadMissing('mbti');
        }

        $targetUserId = $profile->user_id;
        $matchRecord  = Matching::where(function ($q) use ($myUserId, $targetUserId) {
            $q->where('user_id_1', $myUserId)->where('user_id_2', $targetUserId);
        })->orWhere(function ($q) use ($myUserId, $targetUserId) {
            $q->where('user_id_1', $targetUserId)->where('user_id_2', $myUserId);
        })->first();

        $hasVisibilityRelationship = $this->qualifiesVisibilityRelationship($matchRecord);
        $isPrivatePreview = $profile->visibility() === 'private'
            && ! $profile->isVisibleTo(Auth::user(), $hasVisibilityRelationship);

        if (! $isPrivatePreview) {
            abort_unless($profile->isVisibleTo(Auth::user(), $hasVisibilityRelationship), 404);
        }

        if ($myProfile && ! $isPrivatePreview) {
            $mbtiRaw   = $this->matchService->mbtiScore($myProfile, $profile);
            $mbtiScore = $mbtiRaw !== null ? (int) round($mbtiRaw * 100) : null;
            $interestBreakdown = $this->matchService->interestBreakdown($myProfile, $profile);
        }

        return view('connectify.profile', compact(
            'profile',
            'myHasChart',
            'mbtiScore',
            'interestBreakdown',
            'matchRecord',
            'isPrivatePreview'
        ));
    }

    // ── Waiting Area ─────────────────────────────────────────────────────────

    public function waitingArea(Request $request): View
    {
        $myProfile  = Auth::user()->profile;
        $myUserId   = Auth::id();
        $myHasChart = $myProfile?->horoscope?->is_full_chart ?? false;
        $myHasMbti  = filled($myProfile?->mbti?->type);

        if ($myProfile) {
            $myProfile->loadMissing(['mbti', 'interest_tags']);
        }

        [
            'w_zodiac' => $defaultWZodiac,
            'w_mbti' => $defaultWMbti,
            'w_interests' => $defaultWInterests,
        ] = $this->defaultMatchWeights($myHasChart, $myHasMbti);

        $allSigns   = HoroscopeSign::orderBy('name')->pluck('name');
        $filterSign = $request->query('sign');
        $wZodiac    = (int) $request->query('w_zodiac', $defaultWZodiac);
        $wMbti      = (int) $request->query('w_mbti', $defaultWMbti);
        $wInterests = (int) $request->query('w_interests', $defaultWInterests);
        $wZodiac    = max(0, min(100, $wZodiac));
        $wMbti      = max(0, min(100, $wMbti));
        $wInterests = max(0, min(100, $wInterests));

        if (!$myHasMbti) {
            $wMbti = 0;
        }

        if (!$myHasChart && !$myHasMbti && $wInterests === 0) {
            $wInterests = 100;
        }

        $pendingMatches = Matching::where('user_id_2', $myUserId)
            ->where('status', Matching::STATUS_PENDING)
            ->get()
            ->keyBy('user_id_1');

        // Outgoing pending requests the current user sent
        $sentMatchings = Matching::where('user_id_1', $myUserId)
            ->where('status', Matching::STATUS_PENDING)
            ->get();

        $sentProfiles = collect();
        if ($sentMatchings->isNotEmpty()) {
            $sentProfileMap = Profile::whereIn('user_id', $sentMatchings->pluck('user_id_2'))
                ->with($this->publicProfileRelations())
                ->get()
                ->pipe(fn (Collection $profiles) => $this->filterProfilesVisibleToViewer(
                    $profiles,
                    Auth::user(),
                    allowRelationshipVisibility: true
                ))
                ->keyBy('user_id');

            $sentProfiles = $sentMatchings->map(function ($matching) use ($sentProfileMap) {
                $profile = $sentProfileMap->get($matching->user_id_2);
                if (! $profile) {
                    return null;
                }
                return [
                    'profile'      => $profile,
                    'match_id'     => $matching->id,
                    'initiated_at' => $matching->initiated_at,
                ];
            })->filter()->values();
        }

        if ($pendingMatches->isEmpty()) {
            return view('connectify.waiting', [
                'myHasChart' => $myHasChart,
                'myHasMbti'  => $myHasMbti,
                'allSigns'   => $allSigns,
                'filterSign' => $filterSign,
                'wZodiac'    => $wZodiac,
                'wMbti'      => $wMbti,
                'wInterests' => $wInterests,
                'defaultWZodiac' => $defaultWZodiac,
                'defaultWMbti' => $defaultWMbti,
                'defaultWInterests' => $defaultWInterests,
                'ranked'     => collect(),
                'sentProfiles' => $sentProfiles,
            ]);
        }

        $candidates = Profile::whereIn('user_id', $pendingMatches->keys())
            ->with($this->publicProfileRelations())
            ->get();

        $candidates = $this->filterProfilesVisibleToViewer($candidates, Auth::user(), allowRelationshipVisibility: true);

        if ($filterSign) {
            $candidates = $candidates->filter(
                fn ($p) => ($p->horoscope?->horoscope_sign?->name ?? '') === $filterSign
            )->values();
        }

        $chartA = null;
        if ($myHasChart && $myProfile) {
            $myProfile->loadMissing('mbti');
            $anchorA = Horoscope::find($myProfile->horoscope_id);
            $chartA  = BirthChartMapper::load($anchorA);
        }

        $ranked = $candidates->map(function (Profile $profileB) use ($chartA, $myProfile, $myHasChart, $wZodiac, $wMbti, $wInterests, $pendingMatches) {
            $matchRecord      = $pendingMatches->get($profileB->user_id);
            $horoscopeScore   = 50;
            $mbtiScore        = null;
            $interestScore    = 0;
            $interestBreakdown = $this->emptyInterestBreakdown();
            $harmoniousCount  = 0;
            $challengingCount = 0;

            if ($myHasChart && $chartA && $profileB->horoscope?->is_full_chart) {
                $anchorB  = Horoscope::find($profileB->horoscope_id);
                $chartB   = BirthChartMapper::load($anchorB);
                $cacheKey = 'synastry_' . min($myProfile->id, $profileB->id) . '_' . max($myProfile->id, $profileB->id);

                $interaspects = Cache::remember($cacheKey, 3600, function () use ($chartA, $chartB) {
                    try {
                        $result = $this->astrologyService->getSynastry($chartA, $chartB);
                        return $result['interaspects'] ?? [];
                    } catch (\Exception $e) {
                        return null;
                    }
                });

                if ($interaspects !== null) {
                    $analysis         = $this->analyzeSynastry($interaspects, $myProfile, $profileB);
                    $horoscopeScore   = $analysis['score'];
                    $harmoniousCount  = $analysis['harmonious_count'];
                    $challengingCount = $analysis['challenging_count'];
                }
            }

            if ($myProfile) {
                $mbtiRaw       = $this->matchService->mbtiScore($myProfile, $profileB);
                $mbtiScore     = $mbtiRaw !== null ? (int) round($mbtiRaw * 100) : null;
                $interestBreakdown = $this->matchService->interestBreakdown($myProfile, $profileB);
                $interestScore = (int) round($interestBreakdown['interest_score'] * 100);
            }

            $effectiveWZodiac    = ($myHasChart && $profileB->horoscope?->is_full_chart) ? $wZodiac : 0;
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
                'match_id'          => $matchRecord?->id,
                'score'             => $blended,
                'horoscope_score'   => $horoscopeScore,
                'mbti_score'        => $mbtiScore,
                'mbti_type'         => $profileB->mbti?->type,
                'interest_score'    => $interestScore,
                'interest_breakdown'=> $interestBreakdown,
                'harmonious_count'  => $harmoniousCount,
                'challenging_count' => $challengingCount,
            ];
        })
        ->sortByDesc('score')
        ->values();

        return view('connectify.waiting', compact(
            'myHasChart', 'myHasMbti', 'allSigns', 'filterSign', 'ranked', 'wZodiac', 'wMbti', 'wInterests',
            'defaultWZodiac', 'defaultWMbti', 'defaultWInterests', 'sentProfiles'
        ));
    }

    private function defaultMatchWeights(bool $myHasChart, bool $myHasMbti): array
    {
        if ($myHasChart && $myHasMbti) {
            return [
                'w_zodiac' => 10,
                'w_mbti' => 20,
                'w_interests' => 70,
            ];
        }

        if ($myHasChart) {
            return [
                'w_zodiac' => 100,
                'w_mbti' => 0,
                'w_interests' => 0,
            ];
        }

        if ($myHasMbti) {
            return [
                'w_zodiac' => 0,
                'w_mbti' => 50,
                'w_interests' => 50,
            ];
        }

        return [
            'w_zodiac' => 0,
            'w_mbti' => 0,
            'w_interests' => 100,
        ];
    }

    /**
     * @return array{
     *   interest_score:float,
     *   tag_jaccard:float,
     *   category_jaccard:float,
     *   completeness_factor:float,
     *   penalty_applied:bool,
     *   shared_tags:string[],
     *   only_mine_tags:string[],
     *   only_theirs_tags:string[],
     *   notes:string[]
     * }
     */
    private function emptyInterestBreakdown(): array
    {
        return [
            'interest_score' => 0.0,
            'tag_jaccard' => 0.0,
            'category_jaccard' => 0.0,
            'completeness_factor' => 0.0,
            'penalty_applied' => false,
            'shared_tags' => [],
            'only_mine_tags' => [],
            'only_theirs_tags' => [],
            'notes' => [],
        ];
    }

    public function requestMatch(Request $request): RedirectResponse
    {
        $request->validate(['profile_id' => 'required|integer|exists:profiles,id']);

        $myUserId      = Auth::id();
        $targetProfile = Profile::findOrFail($request->profile_id);
        $targetUserId  = $targetProfile->user_id;

        $targetProfile->loadMissing('user.settings');

        if ($myUserId === $targetUserId) {
            return back()->with('error', 'You cannot request a match with yourself.');
        }

        if (! $targetProfile->isVisibleTo(Auth::user(), false)) {
            return back()->with('error', 'This profile is not available for match requests.');
        }

        $existing = Matching::where(function ($q) use ($myUserId, $targetUserId) {
            $q->where('user_id_1', $myUserId)->where('user_id_2', $targetUserId);
        })->orWhere(function ($q) use ($myUserId, $targetUserId) {
            $q->where('user_id_1', $targetUserId)->where('user_id_2', $myUserId);
        })->first();

        if ($existing) {
            return back()->with('error', 'A match relationship already exists between you and this profile.');
        }

        Matching::create([
            'user_id_1'    => $myUserId,
            'user_id_2'    => $targetUserId,
            'status'       => Matching::STATUS_PENDING,
            'initiated_at' => now(),
            'match_points' => 0,
        ]);

        return back()->with('success', 'Match request sent!');
    }

    public function acceptRequest(int $id): RedirectResponse
    {
        $record = Matching::where('id', $id)
            ->where('user_id_2', Auth::id())
            ->where('status', Matching::STATUS_PENDING)
            ->firstOrFail();

        $record->update([
            'status'     => Matching::STATUS_ACCEPTED,
            'matched_at' => now(),
        ]);

        return redirect()->route('connectify.waiting')->with('success', 'Match accepted! You are now connected.');
    }

    public function denyRequest(int $id): RedirectResponse
    {
        $record = Matching::where('id', $id)
            ->where('user_id_2', Auth::id())
            ->where('status', Matching::STATUS_PENDING)
            ->firstOrFail();

        $record->update(['status' => Matching::STATUS_DENIED]);

        return redirect()->route('connectify.waiting')->with('info', 'Request declined.');
    }

    public function blockRequest(int $id): RedirectResponse
    {
        $record = Matching::where('id', $id)
            ->where('user_id_2', Auth::id())
            ->where('status', Matching::STATUS_PENDING)
            ->firstOrFail();

        $record->update(['status' => Matching::STATUS_BLOCKED]);

        return redirect()->route('connectify.waiting')->with('info', 'Profile blocked.');
    }

    public function cancelRequest(int $id): RedirectResponse
    {
        $record = Matching::where('id', $id)
            ->where('user_id_1', Auth::id())
            ->where('status', Matching::STATUS_PENDING)
            ->firstOrFail();

        $record->delete();

        return redirect()->route('connectify.waiting')->with('info', 'Match request withdrawn.');
    }

    // ── Horoscope Matching ────────────────────────────────────────────────────

    public function horoscopeMatching(): View
    {
        $myProfile  = Auth::user()->profile;
        $myHasChart = $myProfile?->horoscope?->is_full_chart ?? false;

        $profiles = $this->profilesWithFullCharts(exclude: $myProfile?->id);
        $profiles = $this->filterProfilesVisibleToViewer($profiles, Auth::user());
        $profiles = $this->filterByConnectionIntent($profiles, Auth::user());

        return view('connectify.horoscope-matching', compact('profiles', 'myProfile', 'myHasChart'));
    }

    public function calculateSynastry(Request $request): View
    {
        $request->validate([
            'profile_b_id' => 'required|integer|exists:profiles,id',
        ]);

        $myProfile = Auth::user()->profile;
        $profiles  = $this->profilesWithFullCharts(exclude: $myProfile?->id);
        $profiles  = $this->filterProfilesVisibleToViewer($profiles, Auth::user());
        $profiles  = $this->filterByConnectionIntent($profiles, Auth::user());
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
        $profileB = Profile::with(['user.settings', 'horoscope.horoscope_sign'])->findOrFail($selectedProfileId);
        abort_unless($profileB->isVisibleTo(Auth::user(), $this->hasRelationshipWithViewer($profileB, Auth::id())), 404);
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
            $apiError = 'The astrology service is temporarily unavailable. Please try again later.';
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
    private function profilesWithFullCharts(?int $exclude): Collection
    {
        return Profile::when($exclude, fn ($q) => $q->where('id', '!=', $exclude))
            ->whereNotNull('horoscope_id')
            ->with($this->publicProfileRelations())
            ->get()
            ->filter(fn ($p) => $p->horoscope?->is_full_chart)
            ->values();
    }

    /** Return all profiles for non-synastry matching, excluding the given id. */
    private function profilesForMatching(?int $exclude): Collection
    {
        return Profile::when($exclude, fn ($q) => $q->where('id', '!=', $exclude))
            ->with($this->publicProfileRelations())
            ->get()
            ->values();
    }

    private function publicProfileRelations(): array
    {
        return [
            'mbti',
            'horoscope.horoscope_sign',
            'horoscope.horoscope_type',
            'user.settings',
            'interest_tags' => fn ($query) => $query
                ->approved()
                ->orderBy('name'),
        ];
    }

    /**
     * Filter candidates based on mutual connection-intent compatibility.
     *
     * connection_filter has two values:
     *   'exclusive'    — closed pool: viewer only sees (and appears to) profiles
     *                    with the same intention AND also set to exclusive.
     *   '' / null      — interchangeable: viewer sees all non-exclusive profiles,
     *                    regardless of what those profiles are seeking.
     *
     * Exclusive profiles are never surfaced to interchangeable viewers, and
     * interchangeable profiles are never surfaced to exclusive viewers.
     */
    private function filterByConnectionIntent(Collection $profiles, $viewer): Collection
    {
        if ($profiles->isEmpty()) {
            return $profiles;
        }

        $viewerProfile  = $viewer?->profile;
        $viewerSettings = $viewer?->settings;

        $viewerIntention = $viewerProfile?->connectify_intention ?? 'both';
        $viewerFilter    = $viewerSettings?->connection_filter;

        return $profiles->filter(function (Profile $p) use ($viewerIntention, $viewerFilter) {
            $pIntention = $p->connectify_intention ?? 'both';
            $pFilter    = $p->user?->settings?->connection_filter;

            // Exclusive viewer: only see same-intention exclusive profiles
            if ($viewerFilter === 'exclusive') {
                return $pIntention === $viewerIntention && $pFilter === 'exclusive';
            }

            // Interchangeable viewer: exclusive profiles are never visible
            if ($pFilter === 'exclusive') {
                return false;
            }

            // Both interchangeable: see everyone
            return true;
        })->values();
    }

    private function filterProfilesVisibleToViewer(Collection $profiles, $viewer, bool $allowRelationshipVisibility = false): Collection
    {
        if ($profiles->isEmpty()) {
            return $profiles;
        }

        $viewerId = $viewer?->id;
        $userIds = $profiles->pluck('user_id')->filter()->unique()->values();
        $relationships = $viewerId
            ? Matching::whereIn('status', $this->visibilityRelationshipStatuses())
            ->where(function ($query) use ($viewerId, $userIds) {
                $query->where(function ($relationshipQuery) use ($viewerId, $userIds) {
                    $relationshipQuery->where('user_id_1', $viewerId)->whereIn('user_id_2', $userIds);
                })->orWhere(function ($relationshipQuery) use ($viewerId, $userIds) {
                    $relationshipQuery->whereIn('user_id_1', $userIds)->where('user_id_2', $viewerId);
                });
            })->get()
            : collect();

        return $profiles->filter(function (Profile $profile) use ($viewer, $relationships, $allowRelationshipVisibility) {
            $hasRelationship = $allowRelationshipVisibility
                ? $relationships->contains(fn (Matching $matching) => $matching->user_id_1 === $profile->user_id || $matching->user_id_2 === $profile->user_id)
                : false;

            return $profile->isVisibleTo($viewer, $hasRelationship);
        })->values();
    }

    private function hasRelationshipWithViewer(Profile $profile, ?int $viewerId): bool
    {
        if (! $viewerId) {
            return false;
        }

        return Matching::whereIn('status', $this->visibilityRelationshipStatuses())
            ->where(function ($query) use ($viewerId, $profile) {
                $query->where(function ($relationshipQuery) use ($viewerId, $profile) {
                    $relationshipQuery->where('user_id_1', $viewerId)->where('user_id_2', $profile->user_id);
                })->orWhere(function ($relationshipQuery) use ($viewerId, $profile) {
                    $relationshipQuery->where('user_id_1', $profile->user_id)->where('user_id_2', $viewerId);
                });
            })->exists();
    }

    private function visibilityRelationshipStatuses(): array
    {
        return [
            Matching::STATUS_PENDING,
            Matching::STATUS_ACCEPTED,
        ];
    }

    private function qualifiesVisibilityRelationship(?Matching $matching): bool
    {
        return $matching !== null
            && in_array($matching->status, $this->visibilityRelationshipStatuses(), true);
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
