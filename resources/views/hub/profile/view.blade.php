@extends('layouts.app')

@section('title', 'My Profile • '.config('app.name'))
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
        ← Back to Profile
    </a>

    {{-- Header --}}
    <div class="text-center mb-10 animate-fade-in">
        <h1 class="text-4xl font-header text-y2k drop-shadow-lg">MY PROFILE</h1>
        <p class="mt-2 font-subheader text-y2k-pink text-base">How others see you on Connectify</p>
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
                    Joined {{ $profile->created_at?->format('M Y') ?? 'recently' }}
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
                <h3 class="font-subheader text-y2k text-base">Personality (MBTI)</h3>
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
                <p class="font-sans text-y2k-violet/50 text-sm">Not set yet</p>
                <a href="{{ route('hub.profile.mbti') }}"
                   class="inline-block mt-3 text-xs font-subheader text-y2k-violet hover:text-y2k transition-colors">
                    Take the MBTI test →
                </a>
            @endif
        </div>

        {{-- Horoscope --}}
        <div class="card-y2k animate-fade-in" style="animation-delay: 220ms">
            <div class="flex items-center gap-3 mb-3">
                <span class="text-2xl">✨</span>
                <h3 class="font-subheader text-y2k text-base">Sun Sign</h3>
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
                <p class="font-sans text-y2k-violet/50 text-sm">Not set yet</p>
                <a href="{{ route('hub.profile.horoscope') }}"
                   class="inline-block mt-3 text-xs font-subheader text-y2k-violet hover:text-y2k transition-colors">
                    Set your sign →
                </a>
            @endif
        </div>

    </div>

    {{-- Interests --}}
    <div class="card-y2k animate-fade-in mt-5" style="animation-delay: 300ms">
        <div class="flex items-center justify-between mb-4">
            <div class="flex items-center gap-3">
                <span class="text-2xl">💫</span>
                <h3 class="font-subheader text-y2k text-base">Interests</h3>
            </div>
            <a href="{{ route('hub.profile.interests') }}"
               class="text-xs font-subheader text-y2k-violet hover:text-y2k transition-colors">Edit →</a>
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
            <p class="font-sans text-y2k-violet/50 text-sm">No interests added yet</p>
            <a href="{{ route('hub.profile.interests') }}"
               class="inline-block mt-3 text-xs font-subheader text-y2k-violet hover:text-y2k transition-colors">
                Add interests →
            </a>
        @endif
    </div>

    {{-- Edit Button --}}
    <div class="flex justify-center mt-8 animate-fade-in" style="animation-delay: 400ms">
        <a href="{{ route('hub.profile.edit') }}" class="btn-gradient px-8 py-3 text-base">
            ✏️ Edit Profile
        </a>
    </div>

</div>
@endsection
