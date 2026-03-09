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
</style>
@endpush

@section('body-classes', 'relative')
@section('wrapper-classes', 'min-h-screen py-12 px-4 sm:px-6 lg:px-8 relative overflow-hidden')

@section('content')
<div class="max-w-4xl mx-auto relative z-10">

    {{-- ── Header ──────────────────────────────────────────────────── --}}
    <div class="text-center mb-8 animate-fade-in">
        <h1 class="text-5xl font-header text-y2k drop-shadow-lg mb-2">YOUR MATCHES</h1>
        <p class="mt-2 font-subheader text-y2k-pink text-lg">Ranked by synastry compatibility</p>
    </div>

    {{-- ── No birth chart warning ───────────────────────────────────── --}}
    @if(!($myHasChart ?? false))
    <div class="card-y2k mb-6 animate-fade-in text-center">
        <p class="font-subheader text-y2k-violet text-base mb-2">Your birth chart is not saved yet.</p>
        <p class="font-sans text-y2k-violet/70 text-sm mb-4">Save your birth chart first so synastry can be calculated for you.</p>
        <a href="{{ route('birthchart.input') }}" class="btn-gradient px-6 py-2 text-sm">Go to Birth Chart →</a>
    </div>
    @else

    {{-- ── Filters ──────────────────────────────────────────────────── --}}
    <div class="card-y2k animate-fade-in mb-8" style="animation-delay: 60ms">
        <form method="GET" action="{{ route('connectify.matching') }}" class="flex flex-col sm:flex-row gap-4 items-end">

            <div class="flex-1">
                <label for="sign" class="block font-sans text-y2k-violet/80 text-xs mb-1 uppercase tracking-wider">
                    Filter by Sun Sign
                </label>
                <select
                    id="sign"
                    name="sign"
                    class="w-full bg-white/5 border border-y2k-violet/30 rounded-y2k text-y2k-violet font-sans text-sm px-3 py-2 focus:outline-none focus:border-y2k-pink/60 transition"
                >
                    <option value="" {{ empty($filterSign) ? 'selected' : '' }}>— All signs —</option>
                    @foreach($allSigns as $sign)
                    <option value="{{ $sign }}" {{ $filterSign === $sign ? 'selected' : '' }}>{{ $sign }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex gap-2 shrink-0">
                <button type="submit" class="btn-gradient px-5 py-2 text-sm">
                    ✨ Filter
                </button>
                @if(!empty($filterSign))
                <a href="{{ route('connectify.matching') }}" class="px-5 py-2 text-sm font-subheader text-y2k-violet/70 hover:text-y2k-violet border border-y2k-violet/20 rounded-y2k transition">
                    Clear
                </a>
                @endif
            </div>
        </form>
    </div>

    {{-- ── Results ──────────────────────────────────────────────────── --}}
    @if($ranked->isEmpty())
    <div class="card-y2k animate-fade-in text-center text-y2k-violet/60 font-sans text-sm" style="animation-delay: 100ms">
        @if(!empty($filterSign))
            No profiles with a saved birth chart found for <strong class="text-y2k-violet">{{ $filterSign }}</strong>.
            <a href="{{ route('connectify.matching') }}" class="text-y2k-pink hover:underline ml-1">Show all</a>
        @else
            No other profiles with a saved birth chart yet. Check back later!
        @endif
    </div>
    @else
    <div class="space-y-4">
        @foreach($ranked as $i => $entry)
        @php
            $profile   = $entry['profile'];
            $score     = $entry['score'];
            $circumference = 2 * pi() * 28;
            $dash      = $circumference * ($score / 100);
            $gap       = $circumference - $dash;
            $ringColor = $score >= 60 ? '#4421F5' : ($score >= 40 ? '#D625FA' : '#f0abfc');
            $delay     = 80 + ($i * 40);
        @endphp
        <div class="card-y2k animate-fade-in flex items-center gap-5" style="animation-delay: {{ $delay }}ms">

            {{-- Score ring --}}
            <div class="score-ring shrink-0">
                <svg width="64" height="64" viewBox="0 0 64 64">
                    <circle cx="32" cy="32" r="28" fill="none" stroke="rgba(255,255,255,.08)" stroke-width="6"/>
                    <circle cx="32" cy="32" r="28" fill="none"
                        stroke="{{ $ringColor }}" stroke-width="6"
                        stroke-linecap="round"
                        stroke-dasharray="{{ number_format($dash, 2) }} {{ number_format($gap, 2) }}"/>
                </svg>
                <div class="score-ring-label">
                    <p class="font-header text-y2k text-sm leading-none">{{ $score }}</p>
                </div>
            </div>

            {{-- Profile info --}}
            <div class="flex-1 min-w-0">
                <p class="font-header text-y2k text-lg leading-tight truncate">{{ $profile->display_name }}</p>
                <p class="font-subheader text-y2k-pink text-sm mt-0.5">
                    {{ $profile->horoscope?->horoscope_sign?->name ?? '—' }}
                    &nbsp;·&nbsp;
                    <span class="text-y2k-violet/70">{{ $entry['summary'] }}</span>
                </p>
                <div class="flex flex-wrap gap-2 mt-2">
                    <span class="rounded-y2k-full px-2 py-0.5 text-xs font-subheader bg-[rgba(68,33,245,0.18)] text-[#a78bfa] border border-[rgba(68,33,245,0.35)]">
                        ✦ {{ $entry['harmonious_count'] }} harmonious
                    </span>
                    <span class="rounded-y2k-full px-2 py-0.5 text-xs font-subheader bg-[rgba(214,37,250,0.15)] text-[#f0abfc] border border-[rgba(214,37,250,0.30)]">
                        ✶ {{ $entry['challenging_count'] }} challenging
                    </span>
                    <span class="rounded-y2k-full px-2 py-0.5 text-xs font-subheader bg-white/[0.07] text-[#c4b5fd] border border-white/12">
                        ◦ {{ $entry['total_aspects'] }} total
                    </span>
                </div>
            </div>

            {{-- View full synastry link --}}
            <form method="POST" action="{{ route('connectify.horoscope-matching.calculate') }}" class="shrink-0">
                @csrf
                <input type="hidden" name="profile_b_id" value="{{ $profile->id }}">
                <button type="submit" class="btn-gradient px-4 py-2 text-xs whitespace-nowrap">
                    Full Chart →
                </button>
            </form>

        </div>
        @endforeach
    </div>
    @endif

    @endif {{-- myHasChart --}}

    {{-- ── Back nav ─────────────────────────────────────────────────── --}}
    <div class="mt-8 text-center animate-fade-in" style="animation-delay: 250ms">
        <a href="{{ route('connectify.index') }}" class="font-subheader text-y2k-violet/60 hover:text-y2k-violet text-sm transition">
            ← Back to Connectify
        </a>
    </div>

</div>
@endsection
