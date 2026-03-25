@extends('layouts.app')

@section('title', __('ui.profile.show_title') . ' • ' . config('app.name'))
@push('head')
    <meta name="description" content="Your Connectify profile — everything about you in one place.">
@endpush

@section('body-classes', 'relative')
@section('wrapper-classes', 'min-h-screen py-10 px-4 sm:px-6 lg:px-8 relative overflow-hidden')

@section('content')
<div class="max-w-3xl mx-auto relative z-10">

    {{-- Back --}}
    <a href="{{ route('hub.profile.index') }}"
       class="inline-flex items-center gap-2 font-subheader text-y2k-violet/80 hover:text-y2k text-sm mb-8 transition-colors">
        {{ __('ui.common.back_to_profile') }}
    </a>

    {{-- Header --}}
    <div class="text-center mb-10 animate-fade-in">
        <h1 class="text-4xl font-header text-y2k drop-shadow-lg">{{ __('ui.profile.show_title') }}</h1>
        <p class="mt-2 font-subheader text-y2k-pink text-base">{{ __('ui.profile.view_subtitle') }}</p>
    </div>

    {{-- Profile Hero Card --}}
    <div class="card-y2k animate-fade-in mb-6" style="animation-delay: 80ms">
        <div class="flex flex-col items-center text-center gap-4">
            {{-- Avatar --}}
            <div class="w-24 h-24 rounded-full flex items-center justify-center text-4xl font-header text-white shadow-lg"
                 style="background: linear-gradient(135deg, #4421F5 0%, #D625FA 100%)">
                {{ strtoupper(substr($profile->display_name, 0, 1)) }}
            </div>

            <div>
                <h2 class="font-header text-y2k text-3xl">{{ $profile->display_name }}</h2>
                <p class="font-subheader text-y2k-violet/60 text-sm mt-0.5">@{{ $profile->username }}</p>
                @if($profile->pronouns)
                    <p class="font-sans text-y2k-violet/50 text-xs mt-1">{{ $profile->pronouns }}</p>
                @endif
            </div>

            @if($profile->biography)
                <p class="font-sans text-y2k-violet/80 text-sm max-w-md leading-relaxed border-t border-y2k-violet/10 pt-4 mt-2">
                    "{{ $profile->biography }}"
                </p>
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
                <div class="w-full border-t border-y2k-violet/10 pt-4 mt-2 space-y-3 text-left">
                    @foreach($filledPrompts as $key => $answer)
                        <div>
                            <p class="font-subheader text-y2k-violet/50 text-xs mb-0.5">{{ $promptLabels[$key] ?? $key }}</p>
                            <p class="font-sans text-y2k-violet text-sm leading-relaxed">{{ $answer }}</p>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Detail pills --}}
            <div class="flex flex-wrap justify-center gap-2 mt-2">
                @if($profile->location)
                    <span class="px-3 py-1 text-xs font-sans text-y2k-violet bg-white/40 rounded-y2k-full border border-y2k-violet/20">
                        📍 {{ $profile->location }}
                    </span>
                @endif
                @if($profile->birthdate)
                    <span class="px-3 py-1 text-xs font-sans text-y2k-violet bg-white/40 rounded-y2k-full border border-y2k-violet/20">
                        🎂 Age {{ \Carbon\Carbon::parse($profile->birthdate)->age }}
                    </span>
                @endif
                @php
                    $genderLabels = [0 => null, 1 => 'Male', 2 => 'Female', 3 => 'Non-binary'];
                @endphp
                @if($profile->gender && isset($genderLabels[$profile->gender]))
                    <span class="px-3 py-1 text-xs font-sans text-y2k-violet bg-white/40 rounded-y2k-full border border-y2k-violet/20">
                        {{ $genderLabels[$profile->gender] }}
                    </span>
                @endif
                <span class="px-3 py-1 text-xs font-sans text-y2k-violet/50 bg-white/30 rounded-y2k-full border border-y2k-violet/10">
                    Joined {{ $profile->created_at?->format('M Y') ?? __('ui.profile.recently_label') }}
                </span>
            </div>
        </div>
    </div>

    {{-- Personality Sections --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">

        {{-- MBTI --}}
        <div class="card-y2k animate-fade-in" style="animation-delay: 160ms">
            <div class="flex items-center gap-3 mb-3">
                <span class="text-2xl">🧠</span>
                <h3 class="font-subheader text-y2k text-base">{{ __('ui.profile.personality_mbti') }}</h3>
            </div>
            @if($profile->mbti)
                @php
                    $mbtiDescriptions = [
                        'INTJ' => 'Architect — Strategic and independent',
                        'INTP' => 'Logician — Innovative and curious',
                        'ENTJ' => 'Commander — Bold and imaginative',
                        'ENTP' => 'Debater — Smart and curious',
                        'INFJ' => 'Advocate — Insightful and principled',
                        'INFP' => 'Mediator — Idealistic and empathetic',
                        'ENFJ' => 'Protagonist — Charismatic and inspiring',
                        'ENFP' => 'Campaigner — Enthusiastic and creative',
                        'ISTJ' => 'Logistician — Reliable and responsible',
                        'ISFJ' => 'Defender — Dedicated and caring',
                        'ESTJ' => 'Executive — Organised and direct',
                        'ESFJ' => 'Consul — Caring and social',
                        'ISTP' => 'Virtuoso — Bold and practical',
                        'ISFP' => 'Adventurer — Flexible and charming',
                        'ESTP' => 'Entrepreneur — Bold and perceptive',
                        'ESFP' => 'Entertainer — Spontaneous and energetic',
                    ];
                    $desc = $mbtiDescriptions[$profile->mbti->type] ?? '';
                @endphp
                <div class="flex items-center gap-3">
                    <span class="text-3xl font-header text-y2k">{{ $profile->mbti->type }}</span>
                    @if($desc)
                        <p class="font-sans text-y2k-violet/70 text-sm">{{ $desc }}</p>
                    @endif
                </div>
            @else
                <p class="font-sans text-y2k-violet/50 text-sm">{{ __('ui.profile.no_personality') }}</p>
                <a href="{{ route('hub.profile.mbti') }}"
                   class="inline-block mt-3 text-xs font-subheader text-y2k-violet hover:text-y2k transition-colors">
                    {{ __('ui.profile.take_mbti_test') }}
                </a>
            @endif
        </div>

        {{-- Horoscope --}}
        <div class="card-y2k animate-fade-in" style="animation-delay: 220ms">
            <div class="flex items-center gap-3 mb-3">
                <span class="text-2xl">✨</span>
                <h3 class="font-subheader text-y2k text-base">{{ __('ui.profile.sun_sign') }}</h3>
            </div>
            @if($profile->horoscope?->horoscope_sign)
                @php
                    $signEmojis = [
                        'Aries'=>'♈','Taurus'=>'♉','Gemini'=>'♊','Cancer'=>'♋',
                        'Leo'=>'♌','Virgo'=>'♍','Libra'=>'♎','Scorpio'=>'♏',
                        'Sagittarius'=>'♐','Capricorn'=>'♑','Aquarius'=>'♒','Pisces'=>'♓',
                    ];
                    $sign = $profile->horoscope->horoscope_sign->name;
                    $emoji = $signEmojis[$sign] ?? '✨';
                @endphp
                <div class="flex items-center gap-3">
                    <span class="text-3xl">{{ $emoji }}</span>
                    <span class="font-header text-y2k text-2xl">{{ $sign }}</span>
                </div>
            @else
                <p class="font-sans text-y2k-violet/50 text-sm">{{ __('ui.profile.no_personality') }}</p>
                <a href="{{ route('hub.profile.horoscope') }}"
                   class="inline-block mt-3 text-xs font-subheader text-y2k-violet hover:text-y2k transition-colors">
                    {{ __('ui.profile.set_sign') }}
                </a>
            @endif
        </div>

    </div>

    {{-- Interests --}}
    <div class="card-y2k animate-fade-in mt-5" style="animation-delay: 300ms">
        <div class="flex items-center justify-between mb-4">
            <div class="flex items-center gap-3">
                <span class="text-2xl">💫</span>
                <h3 class="font-subheader text-y2k text-base">{{ __('ui.profile.interests_label') }}</h3>
            </div>
            <a href="{{ route('hub.profile.interests') }}"
               class="text-xs font-subheader text-y2k-violet hover:text-y2k transition-colors">{{ __('ui.profile.edit_interests_link') }}</a>
        </div>
        @if($profile->interest_tags->count())
            <div class="flex flex-wrap gap-2">
                @foreach($profile->interest_tags as $tag)
                    <span class="px-3 py-1 text-sm font-sans text-y2k-violet bg-white/50 rounded-y2k-full border border-y2k-violet/20">
                        {{ $tag->name }}
                    </span>
                @endforeach
            </div>
        @else
            <p class="font-sans text-y2k-violet/50 text-sm">{{ __('ui.profile.no_interests_yet') }}</p>
            <a href="{{ route('hub.profile.interests') }}"
               class="inline-block mt-3 text-xs font-subheader text-y2k-violet hover:text-y2k transition-colors">
                {{ __('ui.profile.add_interests') }}
            </a>
        @endif
    </div>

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
    <div class="card-y2k animate-fade-in mt-5" style="animation-delay: 360ms">
        <div class="flex items-center gap-3 mb-4">
            <span class="text-2xl">🎯</span>
            <h3 class="font-subheader text-y2k text-base">{{ __('ui.profile.looking_for') }}</h3>
        </div>
        @if($intention && isset($intentionLabels[$intention]))
            <p class="font-sans text-y2k-violet text-sm mb-4">{{ $intentionLabels[$intention] }}</p>
        @endif
        @if($hasRelationship && $profile->is_monogamous !== null)
            <p class="font-subheader text-y2k-violet/60 text-xs uppercase tracking-wide mb-1">{{ __('ui.profile.rel_structure') }}</p>
            <p class="font-sans text-y2k-violet text-sm mb-4">
                {{ $profile->is_monogamous ? __('ui.profile.monogamous') : __('ui.profile.non_monogamous') }}
            </p>
        @endif
        @if($hasRelationship && !empty($profile->relationship_style))
            <p class="font-subheader text-y2k-violet/60 text-xs uppercase tracking-wide mb-2">{{ __('ui.profile.rel_style') }}</p>
            <div class="flex flex-wrap gap-2 mb-4">
                @foreach($profile->relationship_style as $rs)
                    @if(isset($rsLabels[$rs]))
                        <span class="px-3 py-1 bg-y2k/10 border border-y2k/20 rounded-y2k-full text-xs font-subheader text-y2k">
                            {{ $rsLabels[$rs] }}
                        </span>
                    @endif
                @endforeach
            </div>
        @endif
        @if($hasFriendship && !empty($profile->friendship_style))
            <p class="font-subheader text-y2k-violet/60 text-xs uppercase tracking-wide mb-2">{{ __('ui.profile.friendship_style') }}</p>
            <div class="flex flex-wrap gap-2">
                @foreach($profile->friendship_style as $fs)
                    @if(isset($fsLabels[$fs]))
                        <span class="px-3 py-1 bg-y2k-violet/10 border border-y2k-violet/20 rounded-y2k-full text-xs font-subheader text-y2k-violet">
                            {{ $fsLabels[$fs] }}
                        </span>
                    @endif
                @endforeach
            </div>
        @endif
    </div>
    @endif

    {{-- Edit Button --}}
    <div class="flex justify-center mt-8 animate-fade-in" style="animation-delay: 400ms">
        <a href="{{ route('hub.profile.edit') }}" class="btn-gradient px-8 py-3 text-base">
            {{ __('ui.profile.edit_profile_btn') }}
        </a>
    </div>

</div>
@endsection
