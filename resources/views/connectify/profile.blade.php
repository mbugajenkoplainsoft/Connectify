@extends('layouts.app')

@section('title', ($profile->display_name ?? 'Profile') . ' • ' . config('app.name'))

@push('head')
<style>
    @keyframes fadeIn { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
    .animate-fade-in { animation: fadeIn 0.45s ease forwards; }
</style>
@endpush

@section('body-classes', 'relative')
@section('wrapper-classes', 'min-h-screen py-12 px-4 sm:px-6 lg:px-8 relative overflow-hidden')

@section('content')
<div class="max-w-2xl mx-auto relative z-10">

    {{-- ── Header ──────────────────────────────────────────────────── --}}
    <div class="text-center mb-8 animate-fade-in">
        <h1 class="text-5xl font-header text-y2k drop-shadow-lg mb-2">PROFILE</h1>
        <p class="mt-2 font-subheader text-y2k-pink text-lg">Potential match</p>
    </div>

    {{-- ── Main profile card ──────────────────────────────────────── --}}
    <div class="card-y2k animate-fade-in" style="animation-delay: 80ms">

        {{-- Avatar + name --}}
        <div class="flex flex-col items-center text-center pb-6 border-b border-white/10">
            <div class="w-24 h-24 rounded-full flex items-center justify-center text-white text-4xl font-header shadow-lg mb-4"
                 style="background: linear-gradient(135deg, #4421F5, #D625FA)">
                {{ strtoupper(substr($profile->display_name, 0, 1)) }}
            </div>
            <h2 class="text-3xl font-header text-y2k">{{ $profile->display_name }}</h2>
            @if ($profile->username)
                <p class="font-subheader text-y2k-violet/60 text-base mt-1">{{ $profile->username }}</p>
            @endif
            @if ($profile->pronouns)
                <p class="font-sans text-y2k-violet/60 text-sm mt-1">({{ $profile->pronouns }})</p>
            @endif
            @if ($profile->location)
                <p class="font-sans text-y2k-violet/70 text-sm mt-1">📍 {{ $profile->location }}</p>
            @endif
        </div>

        {{-- Biography --}}
        @if ($profile->biography)
        <div class="py-5 border-b border-white/10">
            <p class="font-subheader text-y2k text-xs uppercase tracking-widest mb-2">About</p>
            <p class="font-sans text-y2k-violet/80 text-sm leading-relaxed">{{ $profile->biography }}</p>
        </div>
        @endif

        {{-- Prompts --}}
        @php
            $promptLabels = [
                'win_me_over'  => 'The way to win me over is…',
                'looking_for'  => "I'm looking for someone who…",
                'unusual'      => 'Something unusual about me is…',
                'love_talking' => 'I love talking about…',
                'best_day'     => 'My ideal day looks like…',
            ];
            $filledPrompts = array_filter($profile->prompts ?? [], fn($v) => $v !== null && $v !== '');
        @endphp
        @if (count($filledPrompts))
        <div class="py-5 border-b border-white/10 space-y-4">
            @foreach ($filledPrompts as $key => $answer)
            <div>
                <p class="font-subheader text-y2k-violet/50 text-xs mb-1">{{ $promptLabels[$key] ?? $key }}</p>
                <p class="font-sans text-y2k-violet text-sm leading-relaxed">{{ $answer }}</p>
            </div>
            @endforeach
        </div>
        @endif

        {{-- Personality badges --}}
        <div class="py-5 border-b border-white/10">
            <p class="font-subheader text-y2k text-xs uppercase tracking-widest mb-3">Personality</p>
            <div class="flex flex-wrap gap-3">
                @if ($profile->mbti)
                <div class="flex flex-col items-center px-5 py-3 bg-y2k/10 border border-y2k/25 rounded-y2k min-w-24">
                    <p class="font-subheader text-y2k text-[10px] uppercase tracking-widest mb-1">MBTI</p>
                    <p class="font-header text-y2k text-2xl">{{ $profile->mbti->type }}</p>
                    @if ($mbtiScore !== null)
                    <p class="font-sans text-y2k/70 text-[10px] mt-1">{{ $mbtiScore }}% compatible</p>
                    @endif
                </div>
                @endif

                @if ($profile->horoscope?->horoscope_sign)
                <div class="flex flex-col items-center px-5 py-3 bg-y2k-pink/10 border border-y2k-pink/25 rounded-y2k min-w-24">
                    <p class="font-subheader text-y2k-pink text-[10px] uppercase tracking-widest mb-1">
                        {{ $profile->horoscope->horoscope_type?->name ?? 'Sign' }}
                    </p>
                    <p class="font-header text-y2k-pink text-2xl">{{ $profile->horoscope->horoscope_sign->name }}</p>
                </div>
                @endif

                @if (!$profile->mbti && !$profile->horoscope?->horoscope_sign)
                <p class="font-sans text-y2k-violet/40 text-sm">No personality data set yet.</p>
                @endif
            </div>
        </div>

        {{-- Interests --}}
        <div class="py-5">
            <p class="font-subheader text-y2k text-xs uppercase tracking-widest mb-3">Interests</p>
            @if ($profile->interest_tags->count())
            <div class="flex flex-wrap gap-2">
                @foreach ($profile->interest_tags as $tag)
                <span class="px-3 py-1 bg-y2k-violet/15 border border-y2k-violet/25 rounded-full text-xs font-subheader text-y2k-violet">
                    {{ $tag->name }}
                </span>
                @endforeach
            </div>
            @else
            <p class="font-sans text-y2k-violet/40 text-sm">No interests added yet.</p>
            @endif
        </div>

    </div>

    {{-- ── Synastry CTA ─────────────────────────────────────────────── --}}
    <div class="mt-6 animate-fade-in" style="animation-delay: 200ms">
        @if ($myHasChart && $profile->horoscope?->is_full_chart)
        <div class="card-y2k text-center">
            <p class="font-subheader text-y2k text-base mb-1">Curious about the cosmic connection?</p>
            <p class="font-sans text-y2k-violet/65 text-sm mb-5">Calculate a full synastry chart to see how your planetary placements align.</p>
            <form method="POST" action="{{ route('connectify.horoscope-matching.calculate') }}">
                @csrf
                <input type="hidden" name="profile_b_id" value="{{ $profile->id }}">
                <button type="submit" class="btn-gradient px-8 py-2.5 text-sm">
                    ✨ Calculate Synastry
                </button>
            </form>
        </div>
        @elseif (!$myHasChart)
        <div class="card-y2k text-center">
            <p class="font-subheader text-y2k-violet/70 text-sm mb-3">Save your birth chart to unlock synastry calculations.</p>
            <a href="{{ route('birthchart.input') }}" class="btn-gradient px-6 py-2 text-sm">Go to Birth Chart →</a>
        </div>
        @else
        <div class="card-y2k text-center">
            <p class="font-sans text-y2k-violet/50 text-sm">This profile hasn't saved a full birth chart yet — synastry can't be calculated.</p>
        </div>
        @endif
    </div>

    {{-- ── Back nav ─────────────────────────────────────────────────── --}}
    <div class="mt-6 text-center animate-fade-in" style="animation-delay: 260ms">
        <a href="{{ route('connectify.matching') }}" class="font-subheader text-y2k-violet/60 hover:text-y2k-violet text-sm transition">
            ← Back to Matches
        </a>
    </div>

</div>
@endsection
