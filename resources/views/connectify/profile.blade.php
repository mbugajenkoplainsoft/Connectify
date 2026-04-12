@extends('layouts.app')

@section('title', ($profile->display_name ?? 'Profile') . ' • ' . config('app.name'))

@php
    $isPrivatePreview = $isPrivatePreview ?? false;
@endphp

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
        <h1 class="text-5xl font-header text-y2k drop-shadow-lg mb-2">{{ __('ui.connectify.profile_title') }}</h1>
        <p class="mt-2 font-subheader text-y2k-pink text-lg">{{ __('ui.connectify.profile_subtitle') }}</p>
    </div>

    {{-- ── Main profile card ──────────────────────────────────────── --}}
    @if ($isPrivatePreview)
    <div class="card-y2k animate-fade-in text-center" style="animation-delay: 80ms">
        <div class="flex flex-col items-center gap-4 py-8">
            <div class="w-24 h-24 rounded-full flex items-center justify-center text-white text-3xl font-header shadow-lg"
                 style="background: linear-gradient(135deg, rgba(68, 33, 245, 0.85), rgba(214, 37, 250, 0.85))">
                LOCK
            </div>
            <div class="max-w-md">
                <h2 class="text-3xl font-header text-y2k">{{ __('ui.connectify.private_profile_title') }}</h2>
                <p class="mt-3 font-sans text-y2k-violet/75 text-sm leading-relaxed">
                    {{ __('ui.connectify.private_profile_hint') }}
                </p>
            </div>
        </div>
    </div>
    @else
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
            <p class="font-subheader text-y2k text-xs uppercase tracking-widest mb-2">{{ __('ui.profile.about_label') }}</p>
            <p class="font-sans text-y2k-violet/80 text-sm leading-relaxed">{{ $profile->biography }}</p>
        </div>
        @endif

        {{-- Prompts --}}
        @php
            $promptLabels = [
                'win_me_over'  => __('ui.profile.prompt_win_me_over'),
                'looking_for'  => __('ui.profile.prompt_looking_for'),
                'unusual'      => __('ui.profile.prompt_unusual'),
                'love_talking' => __('ui.profile.prompt_love_talking'),
                'best_day'     => __('ui.profile.prompt_best_day'),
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

        {{-- Personality + Horoscope --}}
        <div class="py-5 border-b border-white/10">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-stretch">
                <div class="flex flex-col h-full">
                    <p class="font-subheader text-y2k text-xs uppercase tracking-widest mb-3">{{ __('ui.connectify.personality_label') }}</p>
                    @if ($profile->mbti)
                    <div class="flex flex-col items-center px-5 py-3 bg-y2k/10 border border-y2k/25 rounded-y2k w-full flex-1">
                        <p class="font-subheader text-y2k text-[10px] uppercase tracking-widest mb-1">MBTI</p>
                        <p class="font-header text-y2k text-2xl">{{ $profile->mbti->type }}</p>
                        @if ($mbtiScore !== null)
                        <p class="font-sans text-y2k/70 text-[10px] mt-1">{{ $mbtiScore }}% compatible</p>
                        @endif
                    </div>
                    @else
                    <p class="font-sans text-y2k-violet/40 text-sm">{{ __('ui.connectify.no_personality_data') }}</p>
                    @endif
                </div>

                <div class="flex flex-col h-full">
                    <p class="font-subheader text-y2k-pink text-xs uppercase tracking-widest mb-3">{{ __('ui.connectify.horoscope_label') }}</p>
                    @if ($profile->horoscope?->horoscope_sign)
                    <div class="flex flex-col items-center px-5 py-3 bg-y2k-pink/10 border border-y2k-pink/25 rounded-y2k w-full flex-1">
                        <p class="font-subheader text-y2k-pink text-[10px] uppercase tracking-widest mb-1">
                            {{ $profile->horoscope->horoscope_type?->name ?? 'Sign' }}
                        </p>
                        <p class="font-header text-y2k-pink text-2xl">{{ $profile->horoscope->horoscope_sign->name }}</p>
                    </div>
                    @else
                    <p class="font-sans text-y2k-violet/40 text-sm">{{ __('ui.connectify.no_horoscope_data') }}</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Interests --}}
        <div class="py-5 border-b border-white/10">
            <p class="font-subheader text-y2k text-xs uppercase tracking-widest mb-3">{{ __('ui.profile.interests_label') }}</p>
            @if ($profile->interest_tags->count())
            <div class="flex flex-wrap gap-2">
                @foreach ($profile->interest_tags as $tag)
                <span class="px-3 py-1 bg-y2k-violet/15 border border-y2k-violet/25 rounded-full text-xs font-subheader text-y2k-violet">
                    {{ $tag->name }}
                </span>
                @endforeach
            </div>
            @else
            <p class="font-sans text-y2k-violet/40 text-sm">{{ __('ui.profile.no_interests_yet') }}</p>
            @endif
        </div>

        @if (is_array($interestBreakdown ?? null))
        <div class="py-5 border-b border-white/10">
            @include('connectify.partials.interest-breakdown', ['breakdown' => $interestBreakdown])
        </div>
        @endif

        {{-- Looking For --}}
        @php
            $intention = $profile->connectify_intention;
            $intentionLabels = [
                'relationship' => __('ui.profile.intention_relationship'),
                'friendship'   => __('ui.profile.intention_friendship'),
                'both'         => __('ui.profile.intention_both'),
            ];
            $rsLabels = [
                'long_term'        => __('ui.profile.long_term'),
                'short_term'       => __('ui.profile.short_term'),
                'based_on_vibes'   => __('ui.profile.based_on_vibes'),
                'open_to_anything' => __('ui.profile.open_to_anything'),
            ];
            $fsLabels = [
                'long_friendship'   => __('ui.profile.long_friendship'),
                'activity_partners' => __('ui.profile.activity_partners'),
                'language_exchange' => __('ui.profile.language_exchange'),
                'online_friends'    => __('ui.profile.online_friends'),
            ];
            $hasRelationship = in_array($intention, ['relationship', 'both']);
            $hasFriendship   = in_array($intention, ['friendship', 'both']);
            $showLookingFor  = $intention || $profile->is_monogamous !== null
                               || !empty($profile->relationship_style)
                               || !empty($profile->friendship_style);
        @endphp
        @if($showLookingFor)
        <div class="py-5">
            <p class="font-subheader text-y2k text-xs uppercase tracking-widest mb-3">{{ __('ui.profile.looking_for') }}</p>
            @if($intention && isset($intentionLabels[$intention]))
                <p class="font-sans text-y2k-violet text-sm mb-3">{{ $intentionLabels[$intention] }}</p>
            @endif
            @if($hasRelationship && $profile->is_monogamous !== null)
                <p class="font-sans text-y2k-violet/60 text-xs mb-1">{{ __('ui.profile.rel_structure') }}</p>
                <p class="font-sans text-y2k-violet text-sm mb-3">
                    {{ $profile->is_monogamous ? __('ui.profile.monogamous') : __('ui.profile.non_monogamous') }}
                </p>
            @endif
            @if($hasRelationship && !empty($profile->relationship_style))
                <p class="font-sans text-y2k-violet/60 text-xs mb-1">{{ __('ui.profile.rel_style') }}</p>
                <div class="flex flex-wrap gap-2 mb-3">
                    @foreach($profile->relationship_style as $rs)
                        @if(isset($rsLabels[$rs]))
                            <span class="px-3 py-1 bg-y2k/10 border border-y2k/25 rounded-full text-xs font-subheader text-y2k">
                                {{ $rsLabels[$rs] }}
                            </span>
                        @endif
                    @endforeach
                </div>
            @endif
            @if($hasFriendship && !empty($profile->friendship_style))
                <p class="font-sans text-y2k-violet/60 text-xs mb-1">{{ __('ui.profile.friendship_style') }}</p>
                <div class="flex flex-wrap gap-2">
                    @foreach($profile->friendship_style as $fs)
                        @if(isset($fsLabels[$fs]))
                            <span class="px-3 py-1 bg-y2k-violet/15 border border-y2k-violet/25 rounded-full text-xs font-subheader text-y2k-violet">
                                {{ $fsLabels[$fs] }}
                            </span>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
        @endif

    </div>

    {{-- ── Synastry CTA ─────────────────────────────────────────────── --}}
    <div class="mt-6 animate-fade-in" style="animation-delay: 200ms">
        @if ($myHasChart && $profile->horoscope?->is_full_chart)
        <div class="card-y2k text-center">
            <p class="font-subheader text-y2k text-base mb-1">{{ __('ui.connectify.synastry_cta_title') }}</p>
            <p class="font-sans text-y2k-violet/65 text-sm mb-5">{{ __('ui.connectify.synastry_cta_hint') }}</p>
            <form method="POST" action="{{ route('connectify.horoscope-matching.calculate') }}">
                @csrf
                <input type="hidden" name="profile_b_id" value="{{ $profile->id }}">
                <button type="submit" class="btn-gradient px-8 py-2.5 text-sm">
                    {{ __('ui.connectify.calc_synastry') }}
                </button>
            </form>
        </div>
        @elseif (!$myHasChart)
        <div class="card-y2k text-center">
            <p class="font-subheader text-y2k-violet/70 text-sm mb-3">{{ __('ui.connectify.missing_chart') }}</p>
            <a href="{{ route('birthchart.input') }}" class="btn-gradient px-6 py-2 text-sm">{{ __('ui.connectify.go_birth_chart') }}</a>
        </div>
        @else
        <div class="card-y2k text-center">
            <p class="font-sans text-y2k-violet/50 text-sm">{{ __('ui.connectify.other_missing_chart') }}</p>
        </div>
        @endif
    </div>

    {{-- ── Match Request Status ────────────────────────────────────────── --}}
    @php
        $myUserId = auth()->id();
    @endphp
    @if ($profile->user_id !== $myUserId)
    <div class="mt-6 animate-fade-in" style="animation-delay: 230ms">
        @if (!$matchRecord)
        {{-- No relationship yet — offer to request --}}
        <div class="card-y2k text-center">
            <p class="font-subheader text-y2k text-base mb-1">{{ __('ui.connectify.connect_title') }}</p>
            <p class="font-sans text-y2k-violet/65 text-sm mb-5">{{ __('ui.connectify.connect_hint', ['name' => $profile->display_name]) }}</p>
            <form method="POST" action="{{ route('connectify.request.send') }}">
                @csrf
                <input type="hidden" name="profile_id" value="{{ $profile->id }}">
                <button type="submit" class="btn-gradient px-8 py-2.5 text-sm">
                    {{ __('ui.connectify.send_request') }}
                </button>
            </form>
        </div>

        @elseif ($matchRecord->user_id_1 == $myUserId && $matchRecord->status === \App\Models\Matching::STATUS_PENDING)
        {{-- Current user sent a request, still pending --}}
        <div class="card-y2k text-center">
            <p class="font-subheader text-y2k-violet/70 text-sm">{{ __('ui.connectify.request_sent') }}</p>
            <p class="font-sans text-y2k-violet/45 text-xs mt-1">{{ __('ui.connectify.pending_acceptance') }}</p>
        </div>

        @elseif ($matchRecord->user_id_2 == $myUserId && $matchRecord->status === \App\Models\Matching::STATUS_PENDING)
        {{-- This profile has sent a request to current user — show waiting area actions --}}
        <div class="card-y2k text-center">
            <p class="font-subheader text-y2k text-base mb-1">{{ __('ui.connectify.wants_to_connect', ['name' => $profile->display_name]) }}</p>
            <p class="font-sans text-y2k-violet/65 text-sm mb-5">{{ __('ui.connectify.waiting_hint') }}</p>
            <div class="flex justify-center gap-3">
                <form method="POST" action="{{ route('connectify.request.accept', $matchRecord->id) }}">
                    @csrf
                    <button type="submit" class="btn-gradient px-6 py-2.5 text-sm">✓ {{ __('ui.connectify.accept') }}</button>
                </form>
                <form method="POST" action="{{ route('connectify.request.deny', $matchRecord->id) }}">
                    @csrf
                    <button type="submit" class="px-6 py-2.5 text-sm font-subheader text-y2k-violet/70 hover:text-y2k-violet border border-y2k-violet/25 hover:border-y2k-violet/50 rounded-y2k transition">✕ {{ __('ui.connectify.deny') }}</button>
                </form>
                <form method="POST" action="{{ route('connectify.request.block', $matchRecord->id) }}">
                    @csrf
                    <button type="submit" class="px-4 py-2.5 text-xs font-sans text-y2k-violet/35 hover:text-y2k-violet/60 border border-y2k-violet/10 hover:border-y2k-violet/25 rounded-y2k transition">{{ __('ui.connectify.block') }}</button>
                </form>
            </div>
        </div>

        @elseif ($matchRecord->status === \App\Models\Matching::STATUS_ACCEPTED)
        {{-- Matched --}}
        <div class="card-y2k text-center">
            <p class="font-subheader text-y2k text-base">{{ __('ui.connectify.already_matched', ['name' => $profile->display_name]) }}</p>
        </div>
        @endif
    </div>
    @endif
    @endif

    {{-- ── Flash messages ───────────────────────────────────────────────── --}}
    @if (session('success'))
    <div class="mt-4 card-y2k text-center animate-fade-in">
        <p class="font-sans text-y2k text-sm">{{ session('success') }}</p>
    </div>
    @endif
    @if (session('error'))
    <div class="mt-4 card-y2k text-center animate-fade-in border-y2k-pink/40">
        <p class="font-sans text-y2k-pink text-sm">{{ session('error') }}</p>
    </div>
    @endif

    {{-- ── Back nav ─────────────────────────────────────────────────── --}}
    <div class="mt-6 text-center animate-fade-in" style="animation-delay: 260ms">
        <a href="{{ route('connectify.matching') }}" class="font-subheader text-y2k-violet/60 hover:text-y2k-violet text-sm transition">
            {{ __('ui.connectify.back_to_matches') }}
        </a>
    </div>

</div>
@endsection
