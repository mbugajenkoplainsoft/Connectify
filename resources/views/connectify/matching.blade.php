@extends('layouts.app')

@section('title', 'Matching • '.config('app.name'))

@push('head')
<style>
    @keyframes fadeIn { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
    .animate-fade-in { animation: fadeIn 0.45s ease forwards; }

    /* Score ring */
    .score-ring { position: relative; display: inline-flex; align-items: center; justify-content: center; }
    .score-ring svg { transform: rotate(-90deg); }
    .score-ring-label { position: absolute; text-align: center; }

    /* Weight sliders – track */
    input[type=range].weight-slider { -webkit-appearance: none; appearance: none; height: 8px; border-radius: 9999px; outline: none; cursor: pointer; }
    input[type=range].weight-slider::-webkit-slider-runnable-track { height: 8px; border-radius: 9999px; }
    input[type=range].weight-slider::-moz-range-track  { height: 8px; border-radius: 9999px; background: rgba(255,255,255,.10); }
    input[type=range].weight-slider::-moz-range-progress { height: 8px; border-radius: 9999px; background: linear-gradient(to right, #4421F5, #9333ea, #D625FA); box-shadow: 0 0 6px rgba(214,37,250,.5); }
    /* Weight sliders – thumb */
    input[type=range].weight-slider::-webkit-slider-thumb { -webkit-appearance: none; appearance: none; width: 20px; height: 20px; margin-top: -6px; border-radius: 50%; background: linear-gradient(135deg, #4421F5, #D625FA); border: 2px solid rgba(255,255,255,.40); cursor: pointer; box-shadow: 0 0 10px rgba(214,37,250,.65), 0 2px 4px rgba(0,0,0,.4); transition: transform .15s ease, box-shadow .15s ease; }
    input[type=range].weight-slider::-webkit-slider-thumb:hover  { transform: scale(1.2); box-shadow: 0 0 18px rgba(214,37,250,.85), 0 2px 6px rgba(0,0,0,.4); }
    input[type=range].weight-slider::-webkit-slider-thumb:active { transform: scale(1.1); }
    input[type=range].weight-slider::-moz-range-thumb { width: 20px; height: 20px; border-radius: 50%; background: linear-gradient(135deg, #4421F5, #D625FA); border: 2px solid rgba(255,255,255,.40); cursor: pointer; box-shadow: 0 0 10px rgba(214,37,250,.65), 0 2px 4px rgba(0,0,0,.4); transition: transform .15s ease, box-shadow .15s ease; }
</style>
@endpush

@section('body-classes', 'relative')
@section('wrapper-classes', 'min-h-screen py-12 px-4 sm:px-6 lg:px-8 relative overflow-hidden')

@section('content')
<div class="max-w-6xl mx-auto relative z-10">

    {{-- ── Header ──────────────────────────────────────────────────── --}}
    <div class="text-center mb-8 animate-fade-in">
        <h1 class="text-5xl font-header text-y2k drop-shadow-lg mb-2">YOUR MATCHES</h1>
        <p class="mt-2 font-subheader text-y2k-pink text-lg">Ranked by synastry compatibility</p>
    </div>

    {{-- ── Two-column layout ────────────────────────────────────────── --}}
    <div class="flex flex-col lg:flex-row gap-6 items-start">

        {{-- ── LEFT: Filters ───────────────────────────────────────── --}}
        <div class="w-full lg:w-80 shrink-0 lg:sticky lg:top-6 space-y-4">

            {{-- ── No birth chart warning ──────────────────────────── --}}
            @if(!($myHasChart ?? false))
            <div class="card-y2k animate-fade-in text-center">
                <p class="font-subheader text-y2k-violet text-base mb-2">Your birth chart is not saved yet.</p>
                <p class="font-sans text-y2k-violet/70 text-sm mb-4">Matching still works with {{ ($myHasMbti ?? false) ? 'MBTI and interests' : 'interests' }}. Horoscope filters stay off until you save a full chart.</p>
                <a href="{{ route('birthchart.input') }}" class="btn-gradient px-6 py-2 text-sm">Go to Birth Chart →</a>
            </div>
            @endif

            {{-- ── Filters card ─────────────────────────────────────── --}}
            <div class="card-y2k animate-fade-in" style="animation-delay: 60ms"
                 x-data="{
                     minMatch:   {{ $minMatch ?? 70 }},
                     wZodiac:    {{ $wZodiac }},
                     wMbti:      {{ $wMbti }},
                     wInterests: {{ $wInterests }},
                     label(v) { if (v === 0) return 'Off'; if (v <= 25) return 'Low'; if (v <= 60) return 'Medium'; if (v <= 85) return 'High'; return 'Dominant'; }
                 }">
                <form method="GET" action="{{ route('connectify.matching') }}" class="flex flex-col gap-5" x-ref="filtersForm">

                    {{-- Sun sign filter --}}
                    <div class="flex flex-col gap-3">
                        <div>
                            <label for="sign" class="block font-sans text-y2k-violet/80 text-xs mb-1 uppercase tracking-wider">
                                Filter by Sun Sign
                            </label>
                            <select
                                id="sign"
                                name="sign"
                                @disabled(!($myHasChart ?? false))
                                @change="$refs.filtersForm.submit()"
                                class="w-full bg-white/5 border border-y2k-violet/30 rounded-y2k text-y2k-violet font-sans text-sm px-3 py-2 focus:outline-none focus:border-y2k-pink/60 transition"
                            >
                                <option value="" {{ empty($filterSign) ? 'selected' : '' }}>— All signs —</option>
                                @foreach($allSigns as $sign)
                                <option value="{{ $sign }}" {{ $filterSign === $sign ? 'selected' : '' }}>{{ $sign }}</option>
                                @endforeach
                            </select>
                            @if(!($myHasChart ?? false))
                            <p class="mt-2 font-sans text-y2k-violet/45 text-xs">Available after saving your birth chart.</p>
                            @endif
                        </div>

                        @if(!empty($filterSign) || ($minMatch ?? 70) !== 70 || $wZodiac !== $defaultWZodiac || $wMbti !== $defaultWMbti || $wInterests !== $defaultWInterests)
                        <div>
                            <a href="{{ route('connectify.matching') }}" class="inline-block px-5 py-2 text-sm font-subheader text-y2k-violet/70 hover:text-y2k-violet border border-y2k-violet/20 rounded-y2k transition">
                                Reset filters
                            </a>
                        </div>
                        @endif
                    </div>

                    {{-- Weight sliders --}}
                    <div class="border-t border-white/10 pt-4">
                        <div class="mb-5">
                            <div class="flex justify-between items-center mb-2">
                                <label for="min_match" class="font-subheader text-y2k-violet text-sm flex items-center gap-1.5">
                                    Minimum Match
                                </label>
                                <span class="font-header text-y2k-pink text-sm tabular-nums" x-text="minMatch + '%'"></span>
                            </div>
                            <input
                                id="min_match"
                                name="min_match"
                                type="range"
                                min="0" max="100" step="1"
                                x-model.number="minMatch"
                                @change="$refs.filtersForm.submit()"
                                class="weight-slider w-full"
                                :style="`background: linear-gradient(to right, #4421F5 0%, #9333ea ${minMatch/2}%, #D625FA ${minMatch}%, rgba(255,255,255,.10) ${minMatch}%)`"
                            >
                            <div class="flex justify-between font-sans text-y2k-violet/35 text-[10px] mt-1">
                                <span>0%</span><span>25%</span><span>50%</span><span>75%</span><span>100%</span>
                            </div>
                            <p class="mt-2 font-sans text-y2k-violet/55 text-xs">
                                Es werden nur Profile mit mindestens <span x-text="minMatch"></span> % angezeigt.
                            </p>
                        </div>
                        <p class="font-sans text-y2k-violet/60 text-xs uppercase tracking-wider mb-4">
                            Scoring weights &mdash; <span class="normal-case">0 = off, 100 = dominant</span>
                        </p>

                        <div class="flex flex-col gap-5">

                            {{-- Interests slider --}}
                            <div>
                                <div class="flex justify-between items-center mb-2">
                                    <label for="w_interests" class="font-subheader text-y2k-violet text-sm flex items-center gap-1.5">
                                        ✦ Interests
                                    </label>
                                    <span class="font-header text-y2k-pink text-sm tabular-nums" x-text="wInterests + '% — ' + label(wInterests)"></span>
                                </div>
                                <input
                                    id="w_interests"
                                    name="w_interests"
                                    type="range"
                                    min="0" max="100" step="5"
                                    x-model.number="wInterests"
                                    @change="$refs.filtersForm.submit()"
                                    class="weight-slider w-full"
                                    :style="`background: linear-gradient(to right, #4421F5 0%, #9333ea ${wInterests/2}%, #D625FA ${wInterests}%, rgba(255,255,255,.10) ${wInterests}%)`"
                                >
                                <div class="flex justify-between font-sans text-y2k-violet/35 text-[10px] mt-1">
                                    <span>Off</span><span>Low</span><span>Med</span><span>High</span><span>Max</span>
                                </div>
                            </div>

                            {{-- Horoscope slider --}}
                            <div>
                                <div class="flex justify-between items-center mb-2">
                                    <label for="w_zodiac" class="font-subheader text-y2k-violet text-sm flex items-center gap-1.5">
                                        ✦ Horoscope
                                    </label>
                                    <span class="font-header text-y2k-pink text-sm tabular-nums" x-text="wZodiac + '% — ' + label(wZodiac)"></span>
                                </div>
                                <input
                                    id="w_zodiac"
                                    name="w_zodiac"
                                    type="range"
                                    min="0" max="100" step="5"
                                    @disabled(!($myHasChart ?? false))
                                    x-model.number="wZodiac"
                                    @change="$refs.filtersForm.submit()"
                                    class="weight-slider w-full"
                                    :style="`background: linear-gradient(to right, #4421F5 0%, #9333ea ${wZodiac/2}%, #D625FA ${wZodiac}%, rgba(255,255,255,.10) ${wZodiac}%)`"
                                >
                                <div class="flex justify-between font-sans text-y2k-violet/35 text-[10px] mt-1">
                                    <span>Off</span><span>Low</span><span>Med</span><span>High</span><span>Max</span>
                                </div>
                                @if(!($myHasChart ?? false))
                                <p class="mt-2 font-sans text-y2k-violet/45 text-xs">Available after saving your birth chart.</p>
                                @endif
                            </div>

                            {{-- MBTI slider --}}
                            <div>
                                <div class="flex justify-between items-center mb-2">
                                    <label for="w_mbti" class="font-subheader text-y2k-violet text-sm flex items-center gap-1.5">
                                        ✦ MBTI
                                    </label>
                                    <span class="font-header text-y2k-pink text-sm tabular-nums" x-text="wMbti + '% — ' + label(wMbti)"></span>
                                </div>
                                <input
                                    id="w_mbti"
                                    name="w_mbti"
                                    type="range"
                                    min="0" max="100" step="5"
                                    @disabled(!($myHasMbti ?? false))
                                    x-model.number="wMbti"
                                    @change="$refs.filtersForm.submit()"
                                    class="weight-slider w-full"
                                    :style="`background: linear-gradient(to right, #4421F5 0%, #9333ea ${wMbti/2}%, #D625FA ${wMbti}%, rgba(255,255,255,.10) ${wMbti}%)`"
                                >
                                <div class="flex justify-between font-sans text-y2k-violet/35 text-[10px] mt-1">
                                    <span>Off</span><span>Low</span><span>Med</span><span>High</span><span>Max</span>
                                </div>
                                @if(!($myHasMbti ?? false))
                                <p class="mt-2 font-sans text-y2k-violet/45 text-xs">Available after adding your MBTI type.</p>
                                @endif
                            </div>

                        </div>

                        {{-- Live effective-weight preview --}}
                        <div class="mt-4 font-sans text-xs text-y2k-violet/50"
                             x-show="wZodiac + wMbti + wInterests > 0">
                            Effective blend:
                            <span class="font-semibold"
                                  x-text="[wZodiac > 0 ? Math.round(wZodiac/(wZodiac+wMbti+wInterests)*100)+'% horoscope' : '', wMbti > 0 ? Math.round(wMbti/(wZodiac+wMbti+wInterests)*100)+'% MBTI' : '', wInterests > 0 ? Math.round(wInterests/(wZodiac+wMbti+wInterests)*100)+'% interests' : ''].filter(s => s).join(' / ')"></span>
                        </div>
                        <div class="mt-2 font-sans text-xs text-y2k-violet/40" x-show="wZodiac + wMbti + wInterests === 0">
                            All weights are off — no matching factors are active.
                        </div>

                    </div>

                </form>
            </div>

        </div>{{-- end LEFT column --}}

        {{-- ── RIGHT: Results ──────────────────────────────────────── --}}
        <div class="flex-1 min-w-0">

            @if($ranked->isEmpty())
            <div class="card-y2k animate-fade-in text-center text-y2k-violet/60 font-sans text-sm" style="animation-delay: 100ms">
                @if(!empty($filterSign))
                    No profiles with a saved birth chart found for <strong class="text-y2k-violet">{{ $filterSign }}</strong>.
                    <a href="{{ route('connectify.matching', ['min_match' => $minMatch ?? 70, 'w_zodiac' => $wZodiac, 'w_mbti' => $wMbti, 'w_interests' => $wInterests]) }}" class="text-y2k-pink hover:underline ml-1">Show all</a>
                @else
                    No matchable profiles found yet. Check back later!
                @endif
            </div>
            @else
            <div class="space-y-3">
                @foreach($ranked as $i => $entry)
                @php
                    $profile       = $entry['profile'];
                    $score         = $entry['score'];
                    $circumference = 2 * pi() * 22;
                    $dash          = $circumference * ($score / 100);
                    $gap           = $circumference - $dash;
                    $ringColor     = $score >= 60 ? '#4421F5' : ($score >= 40 ? '#D625FA' : '#f0abfc');
                    $delay         = 80 + ($i * 35);
                @endphp
                <a href="{{ route('connectify.profile.view', $profile->id) }}"
                   class="card-y2k animate-fade-in flex items-center gap-4 group cursor-pointer hover:border-y2k-pink/40 transition-colors no-underline"
                   style="animation-delay: {{ $delay }}ms">

                    {{-- Score ring --}}
                    <div class="score-ring shrink-0" title="Match score: {{ $score }}">
                        <svg width="52" height="52" viewBox="0 0 52 52">
                            <circle cx="26" cy="26" r="22" fill="none" stroke="rgba(255,255,255,.08)" stroke-width="5"/>
                            <circle cx="26" cy="26" r="22" fill="none"
                                stroke="{{ $ringColor }}" stroke-width="5"
                                stroke-linecap="round"
                                stroke-dasharray="{{ number_format($dash, 2) }} {{ number_format($gap, 2) }}"/>
                        </svg>
                        <div class="score-ring-label">
                            <p class="font-header text-y2k text-xs leading-none">{{ $score }}</p>
                        </div>
                    </div>

                    {{-- Profile summary --}}
                    <div class="flex-1 min-w-0">
                        <p class="font-header text-y2k text-lg leading-tight truncate group-hover:text-y2k-pink transition-colors">
                            {{ $profile->display_name }}
                        </p>
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-1">
                            @if($profile->horoscope?->horoscope_sign)
                            <span class="font-subheader text-y2k-pink text-sm">
                                {{ $profile->horoscope->horoscope_sign->name }}
                            </span>
                            @endif
                            @if($entry['mbti_type'])
                            <span class="font-subheader text-y2k-violet/80 text-sm">
                                {{ $entry['mbti_type'] }}
                            </span>
                            @endif
                            @php
                                $scoreDetails = [];
                                if ($wZodiac > 0 && $entry['horoscope_score'] !== null) $scoreDetails[] = $entry['horoscope_score'].'% synastry';
                                if ($wMbti > 0 && $entry['mbti_score'] !== null)        $scoreDetails[] = $entry['mbti_score'].'% MBTI';
                                if ($wInterests > 0)                                    $scoreDetails[] = $entry['interest_score'].'% interests';
                            @endphp
                            @if(count($scoreDetails) > 0)
                                <span class="font-sans text-y2k-violet/50 text-xs">✦ {{ implode(' · ', $scoreDetails) }}</span>
                            @else
                                <span class="font-sans text-y2k-violet/50 text-xs">
                                    {{ $entry['harmonious_count'] }} harmonious · {{ $entry['challenging_count'] }} challenging
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- Arrow --}}
                    <span class="shrink-0 font-subheader text-y2k-violet/30 group-hover:text-y2k-pink transition-colors text-lg">→</span>

                </a>
                @endforeach
            </div>
            @endif

            {{-- ── Back nav ─────────────────────────────────────────── --}}
            <div class="mt-8 text-center animate-fade-in" style="animation-delay: 250ms">
                <a href="{{ route('connectify.index') }}" class="font-subheader text-y2k-violet/60 hover:text-y2k-violet text-sm transition">
                    ← Back to Connectify
                </a>
            </div>

        </div>{{-- end RIGHT column --}}

    </div>{{-- end two-column flex --}}

</div>
@endsection
