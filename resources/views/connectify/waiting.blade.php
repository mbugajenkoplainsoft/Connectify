@extends('layouts.app')

@section('title', __('ui.connectify.waiting_page_title') . ' • ' . config('app.name'))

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
<div class="max-w-4xl mx-auto relative z-10">

    {{-- ── Header ──────────────────────────────────────────────────── --}}
    <div class="text-center mb-8 animate-fade-in">
        <h1 class="text-5xl font-header text-y2k drop-shadow-lg mb-2">{{ __('ui.connectify.waiting_page_title') }}</h1>
        <p class="mt-2 font-subheader text-y2k-pink text-lg">{{ __('ui.connectify.waiting_page_subtitle') }}</p>
    </div>

    {{-- ── Flash messages ──────────────────────────────────────────── --}}
    @if (session('success'))
    <div class="card-y2k mb-4 animate-fade-in border-y2k/40 text-center">
        <p class="font-sans text-y2k text-sm">{{ session('success') }}</p>
    </div>
    @endif
    @if (session('info'))
    <div class="card-y2k mb-4 animate-fade-in border-y2k-violet/30 text-center">
        <p class="font-sans text-y2k-violet/70 text-sm">{{ session('info') }}</p>
    </div>
    @endif

    {{-- ── Incoming Requests ────────────────────────────────────────────── --}}
    <h2 class="font-subheader text-y2k text-base mb-3 animate-fade-in" style="animation-delay: 70ms">
        {{ __('ui.connectify.incoming_title') }}
        @if($ranked->isNotEmpty())
            <span class="ml-2 px-2 py-0.5 text-xs font-sans bg-y2k/15 border border-y2k/25 rounded-y2k-full text-y2k">{{ $ranked->count() }}</span>
        @endif
    </h2>

    {{-- ── Filters ──────────────────────────────────────────────────── --}}
    @if ($ranked->isNotEmpty() || !empty($filterSign) || $wZodiac !== $defaultWZodiac || $wMbti !== $defaultWMbti || $wInterests !== $defaultWInterests)
    <div class="card-y2k animate-fade-in mb-8" style="animation-delay: 60ms"
         x-data="{
             wZodiac:    {{ $wZodiac }},
             wMbti:      {{ $wMbti }},
             wInterests: {{ $wInterests }},
             label(v) { if (v === 0) return 'Off'; if (v <= 25) return 'Low'; if (v <= 60) return 'Medium'; if (v <= 85) return 'High'; return 'Dominant'; }
         }">
        <form method="GET" action="{{ route('connectify.waiting') }}" class="flex flex-col gap-5">

            {{-- Sun sign filter --}}
            <div class="flex flex-col sm:flex-row gap-4 items-end">
                <div class="flex-1">
                    <label for="sign" class="block font-sans text-y2k-violet/80 text-xs mb-1 uppercase tracking-wider">
                        {{ __('ui.connectify.filter_sign') }}
                    </label>
                    <select
                        id="sign"
                        name="sign"
                        class="w-full bg-white/5 border border-y2k-violet/30 rounded-y2k text-y2k-violet font-sans text-sm px-3 py-2 focus:outline-none focus:border-y2k-pink/60 transition"
                    >
                        <option value="" {{ empty($filterSign) ? 'selected' : '' }}>{{ __('ui.connectify.all_signs') }}</option>
                        @foreach($allSigns as $sign)
                        <option value="{{ $sign }}" {{ $filterSign === $sign ? 'selected' : '' }}>{{ $sign }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex gap-2 shrink-0">
                    <button type="submit" class="btn-gradient px-5 py-2 text-sm">
                        {{ __('ui.connectify.apply_filter') }}
                    </button>
                    @if(!empty($filterSign) || $wZodiac !== $defaultWZodiac || $wMbti !== $defaultWMbti || $wInterests !== $defaultWInterests)
                    <a href="{{ route('connectify.waiting') }}" class="px-5 py-2 text-sm font-subheader text-y2k-violet/70 hover:text-y2k-violet border border-y2k-violet/20 rounded-y2k transition">
                        {{ __('ui.connectify.reset_filters') }}
                    </a>
                    @endif
                </div>
            </div>

            {{-- Weight sliders --}}
            <div class="border-t border-white/10 pt-4">
                <p class="font-sans text-y2k-violet/60 text-xs uppercase tracking-wider mb-4">
                    Scoring weights &mdash; <span class="normal-case">0 = I don't care, 100 = prefer this over all others</span>
                </p>

                <div class="grid sm:grid-cols-2 gap-x-8 gap-y-5">

                    {{-- Horoscope slider --}}
                    <div>
                        <div class="flex justify-between items-center mb-2">
                            <label for="w_zodiac" class="font-subheader text-y2k-violet text-sm flex items-center gap-1.5">
                                ✦ Horoscope
                            </label>
                            <span class="font-header text-y2k-pink text-sm tabular-nums" x-text="wZodiac + ' — ' + label(wZodiac)"></span>
                        </div>
                        <input
                            id="w_zodiac"
                            name="w_zodiac"
                            type="range"
                            min="0" max="100" step="5"
                            x-model.number="wZodiac"
                            class="weight-slider w-full"
                            :style="`background: linear-gradient(to right, #4421F5 0%, #9333ea ${wZodiac/2}%, #D625FA ${wZodiac}%, rgba(255,255,255,.10) ${wZodiac}%)`"
                        >
                        <div class="flex justify-between font-sans text-y2k-violet/35 text-[10px] mt-1">
                            <span>Off</span><span>Low</span><span>Med</span><span>High</span><span>Max</span>
                        </div>
                    </div>

                    {{-- MBTI slider --}}
                    <div>
                        <div class="flex justify-between items-center mb-2">
                            <label for="w_mbti" class="font-subheader text-y2k-violet text-sm flex items-center gap-1.5">
                                ✦ MBTI
                            </label>
                            <span class="font-header text-y2k-pink text-sm tabular-nums" x-text="wMbti + ' — ' + label(wMbti)"></span>
                        </div>
                        <input
                            id="w_mbti"
                            name="w_mbti"
                            type="range"
                            min="0" max="100" step="5"
                            x-model.number="wMbti"
                            class="weight-slider w-full"
                            :style="`background: linear-gradient(to right, #4421F5 0%, #9333ea ${wMbti/2}%, #D625FA ${wMbti}%, rgba(255,255,255,.10) ${wMbti}%)`"
                        >
                        <div class="flex justify-between font-sans text-y2k-violet/35 text-[10px] mt-1">
                            <span>Off</span><span>Low</span><span>Med</span><span>High</span><span>Max</span>
                        </div>
                    </div>

                    {{-- Interests slider --}}
                    <div class="sm:col-span-2">
                        <div class="flex justify-between items-center mb-2">
                            <label for="w_interests" class="font-subheader text-y2k-violet text-sm flex items-center gap-1.5">
                                ✦ Interests
                            </label>
                            <span class="font-header text-y2k-pink text-sm tabular-nums" x-text="wInterests + ' — ' + label(wInterests)"></span>
                        </div>
                        <input
                            id="w_interests"
                            name="w_interests"
                            type="range"
                            min="0" max="100" step="5"
                            x-model.number="wInterests"
                            class="weight-slider w-full"
                            :style="`background: linear-gradient(to right, #4421F5 0%, #9333ea ${wInterests/2}%, #D625FA ${wInterests}%, rgba(255,255,255,.10) ${wInterests}%)`"
                        >
                        <div class="flex justify-between font-sans text-y2k-violet/35 text-[10px] mt-1">
                            <span>Off</span><span>Low</span><span>Med</span><span>High</span><span>Max</span>
                        </div>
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
                    All weights are off — scores default to horoscope only.
                </div>
            </div>

        </form>
    </div>
    @endif

    {{-- ── Results ──────────────────────────────────────────────────── --}}
    @if($ranked->isEmpty())
    <div class="card-y2k animate-fade-in text-center text-y2k-violet/60 font-sans text-sm" style="animation-delay: 100ms">
        @if(!empty($filterSign))
            {{ __('ui.connectify.no_incoming_for') }} <strong class="text-y2k-violet">{{ $filterSign }}</strong> {{ __('ui.connectify.no_incoming_matches_suffix') }}
            <a href="{{ route('connectify.waiting') }}" class="text-y2k-pink hover:underline ml-1">{{ __('ui.connectify.show_all') }}</a>
        @else
            {{ __('ui.connectify.no_incoming') }}
        @endif
    </div>
    @else
    <div class="space-y-3">
        @foreach($ranked as $i => $entry)
        @php
            $profile       = $entry['profile'];
            $score         = $entry['score'];
            $matchId       = $entry['match_id'];
            $circumference = 2 * pi() * 22;
            $dash          = $circumference * ($score / 100);
            $gap           = $circumference - $dash;
            $ringColor     = $score >= 60 ? '#4421F5' : ($score >= 40 ? '#D625FA' : '#f0abfc');
            $delay         = 80 + ($i * 35);
        @endphp
        <div class="card-y2k animate-fade-in" style="animation-delay: {{ $delay }}ms">
            <div class="flex items-center gap-4">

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

                {{-- Profile summary (clickable) --}}
                <a href="{{ route('connectify.profile.view', $profile->id) }}"
                   class="flex-1 min-w-0 group no-underline">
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
                            if ($wZodiac > 0)                                     $scoreDetails[] = $entry['horoscope_score'].' synastry';
                            if ($wMbti > 0 && $entry['mbti_score'] !== null)      $scoreDetails[] = $entry['mbti_score'].' MBTI';
                            if ($wInterests > 0)                                  $scoreDetails[] = $entry['interest_score'].' interests';
                        @endphp
                        @if(count($scoreDetails) > 0)
                            <span class="font-sans text-y2k-violet/50 text-xs">✦ {{ implode(' · ', $scoreDetails) }}</span>
                        @else
                            <span class="font-sans text-y2k-violet/50 text-xs">
                                {{ $entry['harmonious_count'] }} harmonious · {{ $entry['challenging_count'] }} challenging
                            </span>
                        @endif
                    </div>
                </a>

            </div>

            {{-- Accept / Deny / Block actions --}}
            <div class="mt-4 pt-4 border-t border-white/10 flex items-center gap-3">
                <form method="POST" action="{{ route('connectify.request.accept', $matchId) }}" class="shrink-0">
                    @csrf
                    <button type="submit"
                            class="btn-gradient px-5 py-2 text-sm">
                        ✓ {{ __('ui.connectify.accept') }}
                    </button>
                </form>

                <form method="POST" action="{{ route('connectify.request.deny', $matchId) }}" class="shrink-0">
                    @csrf
                    <button type="submit"
                            class="px-5 py-2 text-sm font-subheader text-y2k-violet/70 hover:text-y2k-violet border border-y2k-violet/25 hover:border-y2k-violet/50 rounded-y2k transition">
                        ✕ {{ __('ui.connectify.deny') }}
                    </button>
                </form>

                <form method="POST" action="{{ route('connectify.request.block', $matchId) }}" class="shrink-0 ml-auto">
                    @csrf
                    <button type="submit"
                            class="px-4 py-2 text-xs font-sans text-y2k-violet/35 hover:text-y2k-violet/60 border border-y2k-violet/10 hover:border-y2k-violet/25 rounded-y2k transition">
                        {{ __('ui.connectify.block') }}
                    </button>
                </form>
            </div>
        </div>
        @endforeach
    </div>
    @endif

    {{-- ── Sent Requests ────────────────────────────────────────────────── --}}
    <div class="mt-10 animate-fade-in" style="animation-delay: 200ms">
        <h2 class="font-subheader text-y2k text-base mb-3">
            {{ __('ui.connectify.sent_title') }}
            @if($sentProfiles->isNotEmpty())
                <span class="ml-2 px-2 py-0.5 text-xs font-sans bg-y2k-violet/15 border border-y2k-violet/25 rounded-y2k-full text-y2k-violet">{{ $sentProfiles->count() }}</span>
            @endif
        </h2>

        @if($sentProfiles->isEmpty())
            <div class="card-y2k text-center text-y2k-violet/60 font-sans text-sm">
                {{ __('ui.connectify.no_sent') }}
            </div>
        @else
            <div class="space-y-3">
                @foreach($sentProfiles as $i => $entry)
                @php
                    $profile  = $entry['profile'];
                    $matchId  = $entry['match_id'];
                    $delay    = 80 + ($i * 35);
                @endphp
                <div class="card-y2k animate-fade-in" style="animation-delay: {{ $delay }}ms">
                    <div class="flex items-center gap-4">

                        {{-- Pending indicator --}}
                        <div class="shrink-0 w-13 h-13 flex items-center justify-center">
                            <span class="text-2xl">⏳</span>
                        </div>

                        {{-- Profile summary --}}
                        <a href="{{ route('connectify.profile.view', $profile->id) }}"
                           class="flex-1 min-w-0 group no-underline">
                            <p class="font-header text-y2k text-lg leading-tight truncate group-hover:text-y2k-pink transition-colors">
                                {{ $profile->display_name }}
                            </p>
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-1">
                                @if($profile->horoscope?->horoscope_sign)
                                <span class="font-subheader text-y2k-pink text-sm">
                                    {{ $profile->horoscope->horoscope_sign->name }}
                                </span>
                                @endif
                                @if($profile->mbti?->type)
                                <span class="font-subheader text-y2k-violet/80 text-sm">
                                    {{ $profile->mbti->type }}
                                </span>
                                @endif
                                @if($entry['initiated_at'])
                                <span class="font-sans text-y2k-violet/40 text-xs">
                                    Sent {{ \Carbon\Carbon::parse($entry['initiated_at'])->diffForHumans() }}
                                </span>
                                @endif
                            </div>
                        </a>

                    </div>

                    {{-- Withdraw action --}}
                    <div class="mt-4 pt-4 border-t border-white/10 flex items-center">
                        <form method="POST" action="{{ route('connectify.request.cancel', $matchId) }}" class="shrink-0">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="px-5 py-2 text-sm font-subheader text-y2k-violet/70 hover:text-y2k-violet border border-y2k-violet/25 hover:border-y2k-violet/50 rounded-y2k transition">
                                {{ __('ui.connectify.withdraw') }}
                            </button>
                        </form>
                    </div>
                </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- ── Back nav ─────────────────────────────────────────────────── --}}
    <div class="mt-8 text-center animate-fade-in" style="animation-delay: 250ms">
        <a href="{{ route('connectify.index') }}" class="font-subheader text-y2k-violet/60 hover:text-y2k-violet text-sm transition">
            {{ __('ui.connectify.back_connectify') }}
        </a>
    </div>

</div>
@endsection
