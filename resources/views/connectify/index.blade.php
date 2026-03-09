@extends('layouts.app')

@section('title', 'Connectify • '.config('app.name'))
@push('head')
    <meta name="description" content="Discover your cosmic compatibility — Connectify brings horoscope synastry to life.">
@endpush

@section('body-classes', 'relative')
@section('wrapper-classes', 'min-h-screen py-12 px-4 sm:px-6 lg:px-8 relative overflow-hidden')

@section('content')
<div class="max-w-3xl mx-auto relative z-10">

    {{-- Header --}}
    <div class="text-center mb-10 animate-fade-in">
        <h1 class="text-5xl font-header text-y2k drop-shadow-lg mb-2">CONNECTIFY</h1>
        <p class="mt-2 font-subheader text-y2k-pink text-lg">Let the stars show you the way</p>
    </div>

    {{-- Feature cards --}}
    <div class="flex flex-col gap-4">

        <div class="card-y2k animate-fade-in" style="animation-delay: 100ms">
            <a href="{{ route('connectify.matching') }}"
               class="flex items-start gap-5 hover:scale-[1.01] transition-transform">
                <div class="text-5xl select-none">✨</div>
                <div>
                    <p class="font-subheader text-y2k text-xl mb-1">Your Matches</p>
                    <p class="font-sans text-y2k-violet/75 text-sm leading-relaxed">
                        See all profiles ranked by synastry compatibility with your birth chart.
                        Filter by sun sign to find your best cosmic matches at a glance.
                    </p>
                    <p class="mt-3 inline-block font-subheader text-y2k-pink text-sm border border-y2k-pink/40 rounded-y2k-full px-3 py-0.5">
                        View Rankings →
                    </p>
                </div>
            </a>
        </div>

        <div class="card-y2k animate-fade-in" style="animation-delay: 140ms">
            <a href="{{ route('connectify.waiting') }}"
               class="flex items-start gap-5 hover:scale-[1.01] transition-transform">
                <div class="text-5xl select-none relative">
                    💌
                    @if(($waitingCount ?? 0) > 0)
                    <span class="absolute -top-1 -right-2 min-w-5 h-5 flex items-center justify-center rounded-full bg-y2k-pink text-white font-header text-[10px] px-1 shadow-lg">
                        {{ $waitingCount }}
                    </span>
                    @endif
                </div>
                <div>
                    <p class="font-subheader text-y2k text-xl mb-1">
                        Waiting Area
                        @if(($waitingCount ?? 0) > 0)
                        <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-header bg-y2k-pink/20 text-y2k-pink border border-y2k-pink/30">
                            {{ $waitingCount }} new
                        </span>
                        @endif
                    </p>
                    <p class="font-sans text-y2k-violet/75 text-sm leading-relaxed">
                        Profiles that are interested in you are waiting here.
                        Review each request and choose to accept, deny, or block.
                    </p>
                    <p class="mt-3 inline-block font-subheader text-y2k-pink text-sm border border-y2k-pink/40 rounded-y2k-full px-3 py-0.5">
                        See Who's Waiting →
                    </p>
                </div>
            </a>
        </div>

        <div class="card-y2k animate-fade-in" style="animation-delay: 180ms">
            <a href="{{ route('connectify.horoscope-matching') }}"
               class="flex items-start gap-5 hover:scale-[1.01] transition-transform">
                <div class="text-5xl select-none">🔭</div>
                <div>
                    <p class="font-subheader text-y2k text-xl mb-1">Horoscope Matching</p>
                    <p class="font-sans text-y2k-violet/75 text-sm leading-relaxed">
                        Compare birth charts through synastry — see which planetary energies flow together
                        and which create friction between you and any other profile.
                    </p>
                    <p class="mt-3 inline-block font-subheader text-y2k-pink text-sm border border-y2k-pink/40 rounded-y2k-full px-3 py-0.5">
                        Calculate Synastry →
                    </p>
                </div>
            </a>
        </div>

    </div>

    {{-- Back link --}}
    <div class="mt-8 text-center animate-fade-in" style="animation-delay: 200ms">
        <a href="{{ route('hub') }}" class="font-subheader text-y2k-violet/60 hover:text-y2k-violet text-sm transition">
            ← Back to Hub
        </a>
    </div>

</div>
@endsection
