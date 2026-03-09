@extends('layouts.app')

@section('title', 'Horoscope Matching • '.config('app.name'))

@push('head')
<style>
    @keyframes fadeIn { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
    .animate-fade-in { animation: fadeIn 0.45s ease forwards; }

    /* Score ring */
    .score-ring { position: relative; display: inline-flex; align-items: center; justify-content: center; }
    .score-ring svg { transform: rotate(-90deg); }
    .score-ring-label { position: absolute; text-align: center; }

    /* Aspect badge colours */
    .badge-harmonious  { background: rgba(68,33,245,0.18); color: #a78bfa; border: 1px solid rgba(68,33,245,0.35); }
    .badge-challenging { background: rgba(214,37,250,0.15); color: #f0abfc; border: 1px solid rgba(214,37,250,0.30); }
    .badge-minor       { background: rgba(255,255,255,0.07); color: #c4b5fd; border: 1px solid rgba(255,255,255,0.12); }
</style>
@endpush

@section('body-classes', 'relative')
@section('wrapper-classes', 'min-h-screen py-12 px-4 sm:px-6 lg:px-8 relative overflow-hidden')

@section('content')
<div class="max-w-4xl mx-auto relative z-10">

    {{-- ── Header ──────────────────────────────────────────────────── --}}
    <div class="text-center mb-8 animate-fade-in">
        <h1 class="text-5xl font-header text-y2k drop-shadow-lg mb-2">HOROSCOPE MATCHING</h1>
        <p class="mt-2 font-subheader text-y2k-pink text-lg">Synastry — how the planets align between two charts</p>
    </div>

    {{-- ── Error / warning banner ──────────────────────────────────── --}}
    @if(!empty($apiError))
    <div class="card-y2k border border-y2k-pink/60 bg-y2k-pink/10 mb-6 animate-fade-in text-y2k-pink font-sans text-sm">
        ⚠️ {{ $apiError }}
    </div>
    @endif

    @if(!empty($error))
    <div class="card-y2k border border-y2k-pink/60 bg-y2k-pink/10 mb-6 animate-fade-in text-y2k-pink font-sans text-sm">
        ⚠️ {{ $error }}
    </div>
    @endif

    {{-- ── No birth chart warning ───────────────────────────────────── --}}
    @if(!($myHasChart ?? false))
    <div class="card-y2k mb-6 animate-fade-in text-center">
        <p class="font-subheader text-y2k-violet text-base mb-2">Your birth chart is not saved yet.</p>
        <p class="font-sans text-y2k-violet/70 text-sm mb-4">Save your birth chart first so the synastry calculation can read your planetary positions.</p>
        <a href="{{ route('birthchart.input') }}" class="btn-gradient px-6 py-2 text-sm">Go to Birth Chart →</a>
    </div>
    @endif

    {{-- ── Calculation form ─────────────────────────────────────────── --}}
    <div class="card-y2k animate-fade-in mb-8" style="animation-delay: 80ms">
        <p class="font-subheader text-y2k text-base mb-4">Select a profile to compare:</p>

        <form method="POST" action="{{ route('connectify.horoscope-matching.calculate') }}" class="flex flex-col sm:flex-row gap-4 items-end">
            @csrf

            <div class="flex-1">
                <label for="profile_b_id" class="block font-sans text-y2k-violet/80 text-xs mb-1 uppercase tracking-wider">
                    Compare with
                </label>
                <select
                    id="profile_b_id"
                    name="profile_b_id"
                    class="w-full bg-white/5 border border-y2k-violet/30 rounded-y2k text-y2k-violet font-sans text-sm px-3 py-2 focus:outline-none focus:border-y2k-pink/60 transition"
                    required
                >
                    <option value="" disabled {{ empty($selectedProfileId) ? 'selected' : '' }}>
                        — choose a profile —
                    </option>
                    @forelse($profiles as $p)
                    <option value="{{ $p->id }}" {{ ($selectedProfileId ?? null) == $p->id ? 'selected' : '' }}>
                        {{ $p->display_name }}
                        @if($p->horoscope?->horoscope_sign) ({{ $p->horoscope->horoscope_sign->name }}) @endif
                    </option>
                    @empty
                    <option disabled>No other profiles with a saved birth chart</option>
                    @endforelse
                </select>
                @error('profile_b_id')
                <p class="text-y2k-pink font-sans text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                class="btn-gradient px-6 py-2 text-sm shrink-0"
                {{ ($myHasChart ?? false) ? '' : 'disabled' }}
            >
                ✨ Calculate Synastry
            </button>
        </form>
    </div>

    {{-- ── Results ──────────────────────────────────────────────────── --}}
    @isset($analysis)
    @php
        $score     = $analysis['score'];
        $circumference = 2 * pi() * 44; // r=44
        $dash      = $circumference * ($score / 100);
        $gap       = $circumference - $dash;
        $ringColor = $score >= 60 ? '#4421F5' : ($score >= 40 ? '#D625FA' : '#f0abfc');
        $harmoniousTypes  = ['conjunction','trine','sextile','quintile','biquintile','semisextile','tredecile','decile'];
        $challengingTypes = ['square','opposition','quincunx','semisquare','sesquiquadrate'];
    @endphp

    {{-- Score + summary --}}
    <div class="card-y2k animate-fade-in mb-6" style="animation-delay: 120ms">
        <div class="flex flex-col sm:flex-row items-center gap-6">

            {{-- Score ring --}}
            <div class="score-ring shrink-0">
                <svg width="100" height="100" viewBox="0 0 100 100">
                    <circle cx="50" cy="50" r="44" fill="none" stroke="rgba(255,255,255,.08)" stroke-width="8"/>
                    <circle cx="50" cy="50" r="44" fill="none"
                        stroke="{{ $ringColor }}" stroke-width="8"
                        stroke-linecap="round"
                        stroke-dasharray="{{ number_format($dash, 2) }} {{ number_format($gap, 2) }}"/>
                </svg>
                <div class="score-ring-label">
                    <p class="font-header text-y2k text-2xl leading-none">{{ $score }}</p>
                    <p class="font-sans text-y2k-violet/60 text-[10px]">/ 100</p>
                </div>
            </div>

            {{-- Text summary --}}
            <div class="flex-1 text-center sm:text-left">
                <p class="font-header text-y2k text-2xl mb-1">{{ $analysis['summary'] }}</p>
                <p class="font-sans text-y2k-violet/75 text-sm leading-relaxed">{{ $analysis['summary_message'] }}</p>

                <div class="flex flex-wrap gap-3 mt-4 justify-center sm:justify-start">
                    <span class="badge-harmonious rounded-y2k-full px-3 py-0.5 text-xs font-subheader">
                        ✦ {{ $analysis['harmonious_count'] }} harmonious
                    </span>
                    <span class="badge-challenging rounded-y2k-full px-3 py-0.5 text-xs font-subheader">
                        ✶ {{ $analysis['challenging_count'] }} challenging
                    </span>
                    <span class="badge-minor rounded-y2k-full px-3 py-0.5 text-xs font-subheader">
                        ◦ {{ $analysis['total_aspects'] }} total aspects
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- Key aspects (why they match well/badly) --}}
    @if(!empty($analysis['key_aspects']))
    <div class="card-y2k animate-fade-in mb-6" style="animation-delay: 160ms">
        <h2 class="font-subheader text-y2k text-base mb-4">✨ Key Connections</h2>
        <div class="grid sm:grid-cols-2 gap-3">
            @foreach($analysis['key_aspects'] as $ka)
            <div class="p-3 rounded-y2k border {{ $ka['is_harmonious'] ? 'border-y2k-violet/30 bg-y2k/10' : 'border-y2k-pink/30 bg-y2k-pink/10' }}">
                <div class="flex items-center gap-2 mb-1">
                    <span class="font-subheader text-sm {{ $ka['is_harmonious'] ? 'text-y2k' : 'text-y2k-pink' }}">
                        {{ $ka['pair'] }}
                    </span>
                    <span class="text-xs font-sans opacity-70">{{ $ka['label'] }}</span>
                </div>
                <p class="font-sans text-y2k-violet/70 text-xs leading-snug">
                    {{ ucfirst($ka['description']) }}.
                </p>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Full aspects table --}}
    @if(!empty($interaspects))
    <div class="card-y2k animate-fade-in" style="animation-delay: 200ms">
        <h2 class="font-subheader text-y2k text-base mb-4">📋 All Inter-Chart Aspects</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm font-sans">
                <thead>
                    <tr class="border-b border-white/10 text-y2k-violet/50 text-xs uppercase tracking-wider">
                        <th class="text-left py-2 pr-4">
                            {{ $myProfile->display_name }}
                        </th>
                        <th class="text-left py-2 pr-4">Aspect</th>
                        <th class="text-left py-2 pr-4">
                            {{ $profileB->display_name }}
                        </th>
                        <th class="text-right py-2">Orb</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($interaspects as $asp)
                    @php
                        $type = $asp['aspect'] ?? '';
                        $isHarm = in_array($type, $harmoniousTypes);
                        $isChal = in_array($type, $challengingTypes);
                        $badgeClass = $isHarm ? 'badge-harmonious' : ($isChal ? 'badge-challenging' : 'badge-minor');
                    @endphp
                    <tr class="border-b border-white/5 hover:bg-white/5 transition">
                        <td class="py-2 pr-4 text-y2k font-subheader">{{ $asp['p1'] ?? '—' }}</td>
                        <td class="py-2 pr-4">
                            <span class="{{ $badgeClass }} rounded-y2k-full px-2 py-0.5 text-xs whitespace-nowrap">
                                {{ $asp['glyph'] ?? '' }} {{ $type }}
                            </span>
                        </td>
                        <td class="py-2 pr-4 text-y2k-pink font-subheader">{{ $asp['p2'] ?? '—' }}</td>
                        <td class="py-2 text-right text-y2k-violet/60">
                            {{ isset($asp['orb']) ? number_format((float)$asp['orb'], 1) . '°' : '—' }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @elseif(empty($apiError))
    <div class="card-y2k animate-fade-in text-center text-y2k-violet/60 font-sans text-sm" style="animation-delay: 200ms">
        No inter-chart aspects found. This may indicate insufficient planetary data in one of the charts.
    </div>
    @endif
    @endisset

    {{-- ── Back nav ─────────────────────────────────────────────────── --}}
    <div class="mt-8 text-center animate-fade-in" style="animation-delay: 250ms">
        <a href="{{ route('connectify.index') }}" class="font-subheader text-y2k-violet/60 hover:text-y2k-violet text-sm transition">
            ← Back to Connectify
        </a>
    </div>

</div>
@endsection
