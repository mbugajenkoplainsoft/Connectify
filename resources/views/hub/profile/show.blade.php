@extends('layouts.app')

@section('title', __('ui.profile.show_title') . ' • ' . config('app.name'))
@section('body-classes', 'relative')
@section('wrapper-classes', 'min-h-screen py-12 px-4 sm:px-6 lg:px-8 relative overflow-hidden')

@section('content')
    <div class="max-w-2xl mx-auto relative z-10">
        <div class="text-center mb-8 animate-fade-in">
            <h1 class="text-5xl font-header text-y2k drop-shadow-lg mb-2">{{ __('ui.profile.show_title') }}</h1>
            <p class="mt-2 font-subheader text-y2k-pink text-lg">{{ __('ui.profile.show_subtitle') }}</p>
        </div>

        <div class="card-y2k animate-fade-in" style="animation-delay:100ms">
            {{-- Avatar + name --}}
            <div class="flex flex-col items-center text-center pb-6 border-b border-white/20">
                <div class="w-24 h-24 rounded-full bg-linear-to-br from-y2k to-y2k-pink flex items-center justify-center text-white text-4xl font-header shadow-lg mb-4">
                    {{ strtoupper(substr($profile->display_name ?? auth()->user()->fname, 0, 1)) }}
                </div>
                <h2 class="text-3xl font-header text-y2k">{{ $profile->display_name ?? auth()->user()->fname }}</h2>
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

            {{-- Bio --}}
            @if ($profile->biography)
                <div class="py-4 border-b border-white/20">
                    <p class="font-subheader text-y2k text-xs uppercase tracking-widest mb-2">{{ __('ui.profile.about_label') }}</p>
                    <p class="font-sans text-y2k-violet/80 text-sm leading-relaxed">{{ $profile->biography }}</p>
                </div>
            @endif

            {{-- Profile Prompts --}}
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
            @if(count($filledPrompts))
                <div class="py-4 border-b border-white/20 space-y-4">
                    @foreach($filledPrompts as $key => $answer)
                        <div>
                            <p class="font-subheader text-y2k-violet/50 text-xs mb-1">{{ $promptLabels[$key] ?? $key }}</p>
                            <p class="font-sans text-y2k-violet text-sm leading-relaxed">{{ $answer }}</p>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Badges --}}
            <div class="py-4 border-b border-white/20 flex flex-wrap gap-3">
                @if ($profile->mbti)
                    <div class="flex flex-col items-center px-4 py-3 bg-y2k/10 border border-y2k/20 rounded-y2k min-w-22.5">
                        <p class="font-subheader text-y2k text-xs uppercase tracking-widest mb-1">MBTI</p>
                        <p class="font-header text-y2k text-2xl">{{ $profile->mbti->type }}</p>
                    </div>
                @endif
                @if ($profile->horoscope?->horoscope_sign)
                    <div class="flex flex-col items-center px-4 py-3 bg-y2k-pink/10 border border-y2k-pink/20 rounded-y2k min-w-22.5">
                        <p class="font-subheader text-y2k-pink text-xs uppercase tracking-widest mb-1">
                            {{ $profile->horoscope->horoscope_type?->name ?? 'Sign' }}
                        </p>
                        <p class="font-header text-y2k-pink text-xl">{{ $profile->horoscope->horoscope_sign->name }}</p>
                    </div>
                @endif
            </div>

            {{-- Interests --}}
            @if ($profile->interest_tags->count())
                <div class="py-4 border-b border-white/20">
                    <p class="font-subheader text-y2k text-xs uppercase tracking-widest mb-3">{{ __('ui.profile.interests_label') }}</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($profile->interest_tags as $tag)
                            <span class="px-3 py-1 bg-y2k-violet/15 border border-y2k-violet/25 rounded-full text-xs font-subheader text-y2k-violet">
                                {{ $tag->localized_name }}
                            </span>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="py-4 border-b border-white/20 text-center">
                    <p class="font-sans text-y2k-violet/50 text-sm">{{ __('ui.profile.no_interests_yet') }}</p>
                    <a href="{{ route('hub.profile.interests') }}" class="font-subheader text-y2k-pink hover:text-y2k text-sm transition">{{ __('ui.profile.add_interests') }}</a>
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
                $showSection     = $intention || $profile->is_monogamous !== null
                                   || !empty($profile->relationship_style)
                                   || !empty($profile->friendship_style);
            @endphp
            @if($showSection)
                <div class="py-4">
                    <p class="font-subheader text-y2k text-xs uppercase tracking-widest mb-3">{{ __('ui.profile.looking_for') }}</p>
                    @if($intention && isset($intentionLabels[$intention]))
                        <p class="font-sans text-y2k-violet text-sm mb-3">{{ $intentionLabels[$intention] }}</p>
                    @endif
                    @if($hasRelationship && $profile->is_monogamous !== null)
                        <p class="font-sans text-y2k-violet/70 text-xs mb-1">{{ __('ui.profile.rel_structure') }}</p>
                        <p class="font-sans text-y2k-violet text-sm mb-3">
                            {{ $profile->is_monogamous ? __('ui.profile.monogamous') : __('ui.profile.non_monogamous') }}
                        </p>
                    @endif
                    @if($hasRelationship && !empty($profile->relationship_style))
                        <p class="font-sans text-y2k-violet/70 text-xs mb-1">{{ __('ui.profile.rel_style') }}</p>
                        <div class="flex flex-wrap gap-2 mb-3">
                            @foreach($profile->relationship_style as $rs)
                                @if(isset($rsLabels[$rs]))
                                    <span class="px-3 py-1 bg-y2k/10 border border-y2k/20 rounded-full text-xs font-subheader text-y2k">
                                        {{ $rsLabels[$rs] }}
                                    </span>
                                @endif
                            @endforeach
                        </div>
                    @endif
                    @if($hasFriendship && !empty($profile->friendship_style))
                        <p class="font-sans text-y2k-violet/70 text-xs mb-1">{{ __('ui.profile.friendship_style') }}</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach($profile->friendship_style as $fs)
                                @if(isset($fsLabels[$fs]))
                                    <span class="px-3 py-1 bg-y2k-violet/10 border border-y2k-violet/20 rounded-full text-xs font-subheader text-y2k-violet">
                                        {{ $fsLabels[$fs] }}
                                    </span>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif

        </div>

        {{-- Actions --}}
        <div class="mt-6 flex flex-wrap gap-3 justify-center animate-fade-in" style="animation-delay:200ms">
            <a href="{{ route('hub.profile.edit') }}" class="btn-gradient px-6 py-2 text-sm">{{ __('ui.profile.edit_profile_btn') }}</a>
            <a href="{{ route('hub.profile.index') }}" class="font-subheader text-y2k-pink hover:text-y2k transition px-4 py-2 rounded-y2k hover:bg-white/10">{{ __('ui.profile.profile_menu_btn') }}</a>
        </div>
    </div>
@endsection
