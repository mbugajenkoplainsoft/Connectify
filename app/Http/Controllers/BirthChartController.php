<?php

namespace App\Http\Controllers;

use App\Helpers\BirthChartMapper;
use App\Models\Horoscope;
use App\Services\AstrologyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class BirthChartController extends Controller
{
    public function __construct(
        protected AstrologyService $astrologyService
    ) {}

    /**
     * Show the birth data input form
     */
    public function create(): View
    {
        $prefilledBirthdate = auth()->user()?->profile?->birthdate?->format('Y-m-d');

        return view('birthchart.input', compact('prefilledBirthdate'));
    }

    /**
     * Show the last generated birth chart result from session.
     */
    public function result(): View|RedirectResponse
    {
        $result = session('birthchart_result');

        if (is_array($result) && isset($result['chartData'])) {
            return view('birthchart.result', $result);
        }

        if ($this->authenticatedUserHasSavedFullChart()) {
            return redirect()->route('birthchart.saved');
        }

        return redirect()->route('birthchart.input');
    }

    /**
     * Display the saved birth chart for the authenticated user's profile.
     * Reconstructs chartData from DB records via BirthChartMapper::load().
     */
    public function showSaved(): View|RedirectResponse
    {
        $profile = auth()->user()->profile;

        if (! $profile?->horoscope_id) {
            return redirect()->route('birthchart.input');
        }

        $anchor = Horoscope::find($profile->horoscope_id);

        if (! $anchor || ! $anchor->is_full_chart) {
            return redirect()->route('birthchart.input');
        }

        $chartData      = BirthChartMapper::load($anchor);
        $planets        = $chartData['planets'] ?? [];
        $extendedPoints = $chartData['extended_points'] ?? [];

        // SVG wheel: non-fatal; result view shows a placeholder when null
        $svgWheel = null;
        try {
            $svgWheel = $this->astrologyService->getSvgChartWheel($chartData);
        } catch (\Exception) {}

        $elementDistribution  = $this->astrologyService->calculateElementDistribution($planets, $extendedPoints);
        $modalityDistribution = $this->astrologyService->calculateModalityDistribution($planets, $extendedPoints);
        $genderDistribution   = $this->astrologyService->calculateGenderDistribution($planets, $extendedPoints);

        $input = [
            'birthplace' => $anchor->birth_location ?? '',
            'birthdate'  => $anchor->birth_datetime_utc?->format('Y-m-d') ?? '',
            'birthtime'  => $anchor->birth_datetime_utc?->format('H:i') ?? '',
            'timezone'   => $anchor->birth_timezone ?? '',
        ];

        return view('birthchart.result', compact(
            'chartData', 'input', 'svgWheel',
            'elementDistribution', 'modalityDistribution', 'genderDistribution'
        ));
    }

    /**
     * Process birth data and return chart view
     */
    public function store(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'birthdate' => 'required|date|before:today',
            'birthtime' => 'required|date_format:H:i',
            'birthplace' => 'required|string|min:2|max:255',
            'timezone' => 'nullable|timezone',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            $validated = $validator->validated();
            $chartData = $this->astrologyService->getBirthChart($validated);
            
            // Get SVG chart wheel visualization
            $svgWheel = $this->astrologyService->getSvgChartWheel($chartData);
            
            // Calculate element and modality distributions
            $planets = $chartData['planets'] ?? [];
            $extendedPoints = $chartData['extended_points'] ?? [];
            $elementDistribution = $this->astrologyService->calculateElementDistribution($planets, $extendedPoints);
            $modalityDistribution = $this->astrologyService->calculateModalityDistribution($planets, $extendedPoints);
            $genderDistribution = $this->astrologyService->calculateGenderDistribution($planets, $extendedPoints);

            // Persist the full birth chart for authenticated users who have a profile
            $savedToProfile = false;
            if (auth()->check()) {
                $profile = auth()->user()->profile;
                if ($profile) {
                    try {
                        $anchor = BirthChartMapper::save($profile, $chartData, $validated);

                        // Update profile.horoscope_id when a new anchor was created
                        if ($profile->horoscope_id !== $anchor->id) {
                            $profile->horoscope_id = $anchor->id;
                            $profile->save();
                        }

                        $savedToProfile = true;
                    } catch (\Exception $e) {
                        // Non-fatal: chart display still works; log for debugging
                        Log::warning('BirthChartMapper: failed to persist birth chart', [
                            'user_id' => auth()->id(),
                            'error'   => $e->getMessage(),
                        ]);
                    }
                }
            }

            // Store in session for the result page (PRG flow).
            session()->put('birthchart_result', [
                'chartData'            => $chartData,
                'input'                => $validated,
                'svgWheel'             => $svgWheel,
                'elementDistribution'  => $elementDistribution,
                'modalityDistribution' => $modalityDistribution,
                'genderDistribution'   => $genderDistribution,
                'savedToProfile'       => $savedToProfile,
            ]);

            return redirect()->route('birthchart.result');
            
        } catch (\Exception $e) {
            Log::error('Birth chart generation failed', [
                'user_id' => auth()->id(),
                'exception' => $e::class,
            ]);

            return back()
                ->with('error', __('ui.birthchart.generate_failed_user'))
                ->withInput();
        }
    }

    /**
     * API endpoint for AJAX requests
     */
    public function apiGenerate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'birthdate' => 'required|date|before:today',
            'birthtime' => 'required|date_format:H:i',
            'birthplace' => 'required|string|min:2|max:255',
            'timezone' => 'nullable|timezone',
        ]);

        try {
            $chart = $this->astrologyService->getBirthChart($validated);
            return response()->json([
                'success' => true, 
                'data' => $chart,
                'meta' => [
                    'generated_at' => now()->toIso8601String(),
                    'input' => $validated,
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Birth chart API endpoint failed', [
                'user_id' => auth()->id(),
                'exception' => $e::class,
            ]);
            
            return response()->json([
                'success' => false, 
                'error' => __('ui.birthchart.generate_failed_api'),
            ], 500);
        }
    }

    private function authenticatedUserHasSavedFullChart(): bool
    {
        $horoscopeId = auth()->user()?->profile?->horoscope_id;

        if (! $horoscopeId) {
            return false;
        }

        $anchor = Horoscope::find($horoscopeId);

        return (bool) ($anchor?->is_full_chart);
    }
}
