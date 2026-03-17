@extends('layouts.app')

@section('title', 'My Profile • ' . config('app.name'))
@section('body-classes', 'relative')
@section('wrapper-classes', 'min-h-screen py-12 px-4 sm:px-6 lg:px-8 relative overflow-hidden')

@section('content')
    <div class="max-w-2xl mx-auto relative z-10">
        <div class="text-center mb-8 animate-fade-in">
            <h1 class="text-5xl font-header text-y2k drop-shadow-lg mb-2">My Profile</h1>
            <p class="mt-2 font-subheader text-y2k-pink text-lg">How others see you</p>
        </div>

        <div class="card-y2k animate-fade-in" style="animation-delay:100ms">
            {{-- Avatar + name --}}
            <div class="flex flex-col items-center text-center pb-6 border-b border-white/20">
                <div class="w-24 h-24 rounded-full bg-gradient-to-br from-y2k to-y2k-pink flex items-center justify-center text-white text-4xl font-header shadow-lg mb-4">
                    {{ strtoupper(substr($profile->display_name ?? auth()->user()->name, 0, 1)) }}
                </div>
                <h2 class="text-3xl font-header text-y2k">{{ $profile->display_name ?? auth()->user()->name }}</h2>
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
                    <p class="font-subheader text-y2k text-xs uppercase tracking-widest mb-2">About</p>
                    <p class="font-sans text-y2k-violet/80 text-sm leading-relaxed">{{ $profile->biography }}</p>
                </div>
            @endif

            {{-- Profile Prompts --}}
            @php
                $promptLabels = [
                    'win_me_over'  => 'The way to win me over is...',
                    'looking_for'  => "I'm looking for someone who...",
                    'unusual'      => 'Something unusual about me is...',
                    'love_talking' => 'I love talking about...',
                    'best_day'     => 'My ideal day looks like...',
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
                    <div class="flex flex-col items-center px-4 py-3 bg-y2k/10 border border-y2k/20 rounded-y2k min-w-[90px]">
                        <p class="font-subheader text-y2k text-xs uppercase tracking-widest mb-1">MBTI</p>
                        <p class="font-header text-y2k text-2xl">{{ $profile->mbti->type }}</p>
                    </div>
                @endif
                @if ($profile->horoscope?->horoscope_sign)
                    <div class="flex flex-col items-center px-4 py-3 bg-y2k-pink/10 border border-y2k-pink/20 rounded-y2k min-w-[90px]">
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
                    <p class="font-subheader text-y2k text-xs uppercase tracking-widest mb-3">Interests</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($profile->interest_tags as $tag)
                            <span class="px-3 py-1 bg-y2k-violet/15 border border-y2k-violet/25 rounded-full text-xs font-subheader text-y2k-violet">
                                {{ $tag->name }}
                            </span>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="py-4 border-b border-white/20 text-center">
                    <p class="font-sans text-y2k-violet/50 text-sm">No interests added yet.</p>
                    <a href="{{ route('hub.profile.interests') }}" class="font-subheader text-y2k-pink hover:text-y2k text-sm transition">Add interests →</a>
                </div>
            @endif

            {{-- Looking For --}}
            @php
                $intention = $profile->connectify_intention;
                $intentionLabels = [
                    'relationship' => '💍 Relationship',
                    'friendship'   => '🤝 Friendship',
                    'both'         => '💍 Relationship & 🤝 Friendship',
                ];
                $rsLabels = [
                    'long_term'        => 'Long-term',
                    'short_term'       => 'Short-term',
                    'based_on_vibes'   => 'Based on vibes',
                    'open_to_anything' => 'Open to anything',
                ];
                $fsLabels = [
                    'long_friendship'   => 'Long-term friendship',
                    'activity_partners' => 'Activity partners',
                    'language_exchange' => 'Language exchange',
                    'online_friends'    => 'Online friends',
                ];
                $hasRelationship = in_array($intention, ['relationship', 'both']);
                $hasFriendship   = in_array($intention, ['friendship', 'both']);
                $showSection     = $intention || $profile->is_monogamous !== null
                                   || !empty($profile->relationship_style)
                                   || !empty($profile->friendship_style);
            @endphp
            @if($showSection)
                <div class="py-4">
                    <p class="font-subheader text-y2k text-xs uppercase tracking-widest mb-3">Looking For</p>
                    @if($intention && isset($intentionLabels[$intention]))
                        <p class="font-sans text-y2k-violet text-sm mb-3">{{ $intentionLabels[$intention] }}</p>
                    @endif
                    @if($hasRelationship && $profile->is_monogamous !== null)
                        <p class="font-sans text-y2k-violet/70 text-xs mb-1">Relationship structure</p>
                        <p class="font-sans text-y2k-violet text-sm mb-3">
                            {{ $profile->is_monogamous ? '💍 Monogamous' : '🌈 Non-monogamous / open' }}
                        </p>
                    @endif
                    @if($hasRelationship && !empty($profile->relationship_style))
                        <p class="font-sans text-y2k-violet/70 text-xs mb-1">Relationship style</p>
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
                        <p class="font-sans text-y2k-violet/70 text-xs mb-1">Friendship style</p>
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
            <a href="{{ route('hub.profile.edit') }}" class="btn-gradient px-6 py-2 text-sm">Edit Profile</a>
            <a href="{{ route('hub.profile.index') }}" class="font-subheader text-y2k-pink hover:text-y2k transition px-4 py-2 rounded-y2k hover:bg-white/10">← Profile Menu</a>
        </div>
    </div>
@endsection
