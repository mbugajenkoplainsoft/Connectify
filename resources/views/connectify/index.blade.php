@extends('layouts.app')

@section('title', __('ui.connectify.title') . ' • ' . config('app.name'))
@push('head')
    <meta name="description" content="Discover people who truly match you — Connectify brings real connections to life through shared interests, personality, and optional astrology insights.">
@endpush

@section('body-classes', 'relative')
@section('wrapper-classes', 'min-h-screen py-12 px-4 sm:px-6 lg:px-8 relative overflow-hidden')

@section('content')
<div class="max-w-3xl mx-auto relative z-10">

    {{-- Header --}}
    <div class="text-center mb-10 animate-fade-in">
        <h1 class="text-5xl font-header text-y2k drop-shadow-lg mb-2">{{ __('ui.connectify.title') }}</h1>
        <p class="mt-2 font-subheader text-y2k-pink text-lg">{{ __('ui.connectify.subtitle') }}</p>
    </div>

    {{-- Feature cards --}}
    <div class="flex flex-col gap-4">

        <div class="card-y2k animate-fade-in" style="animation-delay: 100ms">
            <a href="{{ route('connectify.matching') }}"
               class="flex items-start gap-5 hover:scale-[1.01] transition-transform">
                <div class="text-5xl select-none">✨</div>
                <div>
                    <p class="font-subheader text-y2k text-xl mb-1">{{ __('ui.connectify.matches_title') }}</p>
                    <p class="font-sans text-y2k-violet/75 text-sm leading-relaxed">
                        {{ __('ui.connectify.matches_desc') }}
                    </p>
                    <p class="mt-3 inline-block font-subheader text-y2k-pink text-sm border border-y2k-pink/40 rounded-y2k-full px-3 py-0.5">
                        {{ __('ui.connectify.matches_btn') }}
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
                        {{ __('ui.connectify.waiting_title') }}
                        @if(($waitingCount ?? 0) > 0)
                        <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-header bg-y2k-pink/20 text-y2k-pink border border-y2k-pink/30">
                            {{ __('ui.connectify.new_badge', ['count' => $waitingCount]) }}
                        </span>
                        @endif
                    </p>
                    <p class="font-sans text-y2k-violet/75 text-sm leading-relaxed">
                        {{ __('ui.connectify.waiting_desc') }}
                    </p>
                    <p class="mt-3 inline-block font-subheader text-y2k-pink text-sm border border-y2k-pink/40 rounded-y2k-full px-3 py-0.5">
                        {{ __('ui.connectify.waiting_btn') }}
                    </p>
                </div>
            </a>
        </div>

    </div>

    {{-- Back link --}}
    <div class="mt-8 text-center animate-fade-in" style="animation-delay: 200ms">
        <a href="{{ route('hub') }}" class="font-subheader text-y2k-violet/60 hover:text-y2k-violet text-sm transition">
            {{ __('ui.common.back_to_hub') }}
        </a>
    </div>

</div>
@endsection
