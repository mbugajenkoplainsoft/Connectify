@extends('layouts.app')

@section('title', 'Profile • ' . config('app.name'))
@section('body-classes', 'relative')
@section('wrapper-classes', 'min-h-screen py-12 px-4 sm:px-6 lg:px-8 relative overflow-hidden')

@section('content')
    <div class="max-w-3xl mx-auto relative z-10">
        {{-- Header --}}
        <div class="text-center mb-8 animate-fade-in">
            <h1 class="text-5xl font-header text-y2k drop-shadow-lg mb-2">PROFILE</h1>
            <p class="mt-2 font-subheader text-y2k-pink text-lg">Manage your account and personality</p>
        </div>

        {{-- Profile summary card --}}
        <div class="card-y2k animate-fade-in mb-8" style="animation-delay:100ms">
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-full flex items-center justify-center text-white text-2xl font-header shadow-lg shrink-0"
                     style="background: linear-gradient(135deg, #4421F5, #D625FA)">
                    {{ strtoupper(substr($profile->display_name, 0, 1)) }}
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-header text-y2k text-xl truncate">{{ $profile->display_name }}</p>
                    <p class="font-subheader text-y2k-violet/70 text-sm">{{ $profile->username }}</p>
                    <div class="flex flex-wrap gap-2 mt-2">
                        @if($profile->mbti)
                            <span class="px-2 py-0.5 bg-y2k/20 border border-y2k/30 rounded-y2k-full text-xs font-subheader text-y2k">{{ $profile->mbti->type }}</span>
                        @endif
                        @if($profile->horoscope?->horoscope_sign)
                            <span class="px-2 py-0.5 bg-y2k-pink/20 border border-y2k-pink/30 rounded-y2k-full text-xs font-subheader text-y2k-pink">{{ $profile->horoscope->horoscope_sign->name }}</span>
                        @endif
                        @if($profile->interest_tags->count())
                            <span class="px-2 py-0.5 bg-y2k-violet/20 border border-y2k-violet/30 rounded-y2k-full text-xs font-subheader text-y2k-violet">{{ $profile->interest_tags->count() }} interests</span>
                        @endif
                    </div>
                </div>
                <a href="{{ route('hub.profile.show') }}" class="btn-gradient px-4 py-2 text-sm shrink-0">
                    View
                </a>
            </div>
        </div>

        {{-- Navigation grid --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <a href="{{ route('hub.profile.show') }}"
               class="card-y2k animate-fade-in flex items-start gap-4 hover:scale-[1.02] transition-transform" style="animation-delay:150ms">
                <div class="text-3xl">👤</div>
                <div>
                    <p class="font-subheader text-y2k text-base">My Profile</p>
                    <p class="font-sans text-y2k-violet/70 text-sm mt-1">See what others see on your profile</p>
                </div>
            </a>

            <a href="{{ route('hub.profile.edit') }}"
               class="card-y2k animate-fade-in flex items-start gap-4 hover:scale-[1.02] transition-transform" style="animation-delay:200ms">
                <div class="text-3xl">✏️</div>
                <div>
                    <p class="font-subheader text-y2k-pink text-base">Edit Profile</p>
                    <p class="font-sans text-y2k-violet/70 text-sm mt-1">Bio, display name, prompts, and public details</p>
                </div>
            </a>

            <a href="{{ route('hub.profile.information') }}"
               class="card-y2k animate-fade-in flex items-start gap-4 hover:scale-[1.02] transition-transform" style="animation-delay:250ms">
                <div class="text-3xl">🔐</div>
                <div>
                    <p class="font-subheader text-y2k-violet text-base">Account Information</p>
                    <p class="font-sans text-y2k-violet/70 text-sm mt-1">Birthdate, email address, password</p>
                </div>
            </a>

            <a href="{{ route('hub.profile.mbti') }}"
               class="card-y2k animate-fade-in flex items-start gap-4 hover:scale-[1.02] transition-transform" style="animation-delay:300ms">
                <div class="text-3xl">🧠</div>
                <div>
                    <p class="font-subheader text-y2k text-base">MBTI Test</p>
                    <p class="font-sans text-y2k-violet/70 text-sm mt-1">Discover your personality type with a quiz</p>
                    @if($profile->mbti)
                        <span class="inline-block mt-1 px-2 py-0.5 text-xs font-subheader text-white rounded-y2k-full"
                              style="background: linear-gradient(135deg, #4421F5, #9B42F5)">{{ $profile->mbti->type }}</span>
                    @endif
                </div>
            </a>

            <a href="{{ route('hub.profile.horoscope') }}"
               class="card-y2k animate-fade-in flex items-start gap-4 hover:scale-[1.02] transition-transform" style="animation-delay:350ms">
                <div class="text-3xl">✨</div>
                <div>
                    <p class="font-subheader text-y2k-pink text-base">Horoscope</p>
                    <p class="font-sans text-y2k-violet/70 text-sm mt-1">Set your zodiac sign or generate your birth chart</p>
                    @if($profile->horoscope?->horoscope_sign)
                        <span class="inline-block mt-1 px-2 py-0.5 text-xs font-subheader text-white rounded-y2k-full"
                              style="background: linear-gradient(135deg, #9B42F5, #D625FA)">{{ $profile->horoscope->horoscope_sign->name }}</span>
                    @endif
                </div>
            </a>

            <a href="{{ route('hub.profile.interests') }}"
               class="card-y2k animate-fade-in flex items-start gap-4 hover:scale-[1.02] transition-transform" style="animation-delay:400ms">
                <div class="text-3xl">💫</div>
                <div>
                    <p class="font-subheader text-y2k-violet text-base">Interests</p>
                    <p class="font-sans text-y2k-violet/70 text-sm mt-1">Pick tags that define what you love</p>
                    @if($profile->interest_tags->count())
                        <span class="inline-block mt-1 px-2 py-0.5 text-xs font-subheader text-y2k-violet bg-y2k-violet/10 border border-y2k-violet/20 rounded-y2k-full">
                            {{ $profile->interest_tags->count() }} selected
                        </span>
                    @endif
                </div>
            </a>

            <a href="{{ route('hub.profile.preferences') }}"
               class="card-y2k animate-fade-in flex items-start gap-4 hover:scale-[1.02] transition-transform" style="animation-delay:430ms">
                <div class="text-3xl">🎯</div>
                <div>
                    <p class="font-subheader text-y2k-pink text-base">Matching Preferences</p>
                    <p class="font-sans text-y2k-violet/70 text-sm mt-1">What you're here for and who you want to connect with</p>
                    <div class="flex flex-wrap gap-2 mt-2">
                        @php
                            $intentionLabels = ['relationship' => '💘 Relationship', 'friendship' => '🤝 Friendship', 'both' => '✨ Both'];
                        @endphp
                        @if($profile->connectify_intention)
                            <span class="inline-block px-2 py-0.5 text-xs font-subheader text-y2k bg-y2k/10 border border-y2k/20 rounded-y2k-full">
                                {{ $intentionLabels[$profile->connectify_intention] ?? $profile->connectify_intention }}
                            </span>
                        @endif
                        @if($settings->connection_type && $settings->connection_type !== 'both')
                            <span class="inline-block px-2 py-0.5 text-xs font-subheader text-y2k-pink bg-y2k-pink/10 border border-y2k-pink/20 rounded-y2k-full">
                                {{ ucfirst($settings->connection_type) }}
                            </span>
                        @endif
                        @if(!empty($settings->preferred_genders) && !in_array('any', $settings->preferred_genders))
                            <span class="inline-block px-2 py-0.5 text-xs font-subheader text-y2k-violet bg-y2k-violet/10 border border-y2k-violet/20 rounded-y2k-full">
                                {{ count($settings->preferred_genders) }} gender pref{{ count($settings->preferred_genders) !== 1 ? 's' : '' }}
                            </span>
                        @endif
                    </div>
                </div>
            </a>

            <a href="{{ route('hub.profile.settings') }}"
               class="card-y2k animate-fade-in flex items-start gap-4 hover:scale-[1.02] transition-transform" style="animation-delay:450ms">
                <div class="text-3xl">⚙️</div>
                <div>
                    <p class="font-subheader text-y2k text-base">Settings</p>
                    <p class="font-sans text-y2k-violet/70 text-sm mt-1">Privacy, accessibility, export, deactivation</p>
                    <div class="flex flex-wrap gap-2 mt-2">
                        @if(($settings->profile_visibility ?? 'public') !== 'public')
                            <span class="inline-block px-2 py-0.5 text-xs font-subheader text-y2k bg-y2k/10 border border-y2k/20 rounded-y2k-full">
                                {{ str_replace('_', ' ', $settings->profile_visibility) }}
                            </span>
                        @endif
                        @if($settings->dark_mode ?? false)
                            <span class="inline-block px-2 py-0.5 text-xs font-subheader text-y2k-pink bg-y2k-pink/10 border border-y2k-pink/20 rounded-y2k-full">
                                Dark mode
                            </span>
                        @endif
                    </div>
                </div>
            </a>
        </div>

        {{-- Back nav --}}
        <div class="mt-8 text-center animate-fade-in" style="animation-delay:450ms">
            <a href="{{ route('hub') }}" class="font-subheader text-y2k-pink hover:text-y2k transition px-4 py-2 rounded-y2k hover:bg-white/10">
                ← Back to Hub
            </a>
        </div>
    </div>
@endsection
