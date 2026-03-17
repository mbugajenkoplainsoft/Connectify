@extends('layouts.app')

@section('title', 'Edit Profile • '.config('app.name'))
@push('head')
    <meta name="description" content="Edit your public Connectify profile.">
@endpush

@section('body-classes', 'relative')
@section('wrapper-classes', 'min-h-screen py-10 px-4 sm:px-6 lg:px-8 relative overflow-hidden')

@section('content')
<div class="max-w-2xl mx-auto relative z-10">

    {{-- Back --}}
    <a href="{{ route('hub.profile.index') }}"
       class="inline-flex items-center gap-2 font-subheader text-y2k-violet/80 hover:text-y2k text-sm mb-8 transition-colors">
        ← Back to Profile
    </a>

    {{-- Header --}}
    <div class="text-center mb-10 animate-fade-in">
        <h1 class="text-4xl font-header text-y2k drop-shadow-lg">EDIT PROFILE</h1>
        <p class="mt-2 font-subheader text-y2k-pink text-base">What others see when they discover you</p>
    </div>

    {{-- Success --}}
    @if(session('status') === 'profile-updated')
        <div class="mb-6 p-4 card-y2k border-green-400/50 animate-fade-in" role="alert">
            <p class="font-subheader text-green-700">Profile updated successfully!</p>
        </div>
    @endif

    <form action="{{ route('hub.profile.edit.update') }}" method="POST"
          class="space-y-6 animate-fade-in" style="animation-delay: 80ms">
        @csrf
        @method('PATCH')

        {{-- Display Name + Username --}}
        <div class="card-y2k space-y-5">
            <h2 class="font-subheader text-y2k text-base border-b border-y2k-violet/10 pb-3">Identity</h2>

            <div>
                <label for="display_name" class="block text-sm font-subheader text-y2k-violet mb-1">
                    Display Name <span class="text-y2k-pink">*</span>
                </label>
                <input type="text" id="display_name" name="display_name"
                       value="{{ old('display_name', $profile->display_name) }}"
                       maxlength="25" required
                       class="input-y2k @error('display_name') border-red-400 @enderror"
                       placeholder="How you appear to others">
                @error('display_name')
                    <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                @enderror
                <p class="mt-1 text-xs text-y2k-violet/50 font-sans">Max 25 characters</p>
            </div>

            <div>
                <label for="username" class="block text-sm font-subheader text-y2k-violet mb-1">
                    Username <span class="text-y2k-pink">*</span>
                </label>
                <div class="relative">
                    <span class="absolute left-4 top-1/2 -translate-y-1/2 font-subheader text-y2k-violet/50 text-sm">@</span>
                    <input type="text" id="username" name="username"
                           value="{{ old('username', $profile->username) }}"
                           maxlength="20" required
                           class="input-y2k pl-8 @error('username') border-red-400 @enderror"
                           placeholder="your_handle">
                </div>
                @error('username')
                    <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                @enderror
                <p class="mt-1 text-xs text-y2k-violet/50 font-sans">Letters, numbers, underscores. Max 20 characters.</p>
            </div>

            <div>
                <label for="pronouns" class="block text-sm font-subheader text-y2k-violet mb-1">Pronouns</label>
                <input type="text" id="pronouns" name="pronouns"
                       value="{{ old('pronouns', $profile->pronouns) }}"
                       maxlength="100"
                       class="input-y2k @error('pronouns') border-red-400 @enderror"
                       placeholder="e.g., she/her, they/them">
                @error('pronouns')
                    <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="location" class="block text-sm font-subheader text-y2k-violet mb-1">Location</label>
                <input type="text" id="location" name="location"
                       value="{{ old('location', $profile->location) }}"
                       maxlength="100"
                       class="input-y2k @error('location') border-red-400 @enderror"
                       placeholder="e.g., Vienna, Austria">
                @error('location')
                    <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Biography --}}
        <div class="card-y2k space-y-3">
            <h2 class="font-subheader text-y2k text-base border-b border-y2k-violet/10 pb-3">About You</h2>
            <div x-data="{ count: {{ strlen(old('biography', $profile->biography ?? '')) }} }">
                <label for="biography" class="block text-sm font-subheader text-y2k-violet mb-1">
                    Bio
                    <span class="text-y2k-violet/40 font-sans font-normal"
                          x-text="'(' + count + '/100)'"></span>
                </label>
                <textarea id="biography" name="biography"
                          maxlength="100" rows="3"
                          x-on:input="count = $el.value.length"
                          class="input-y2k resize-none @error('biography') border-red-400 @enderror"
                          placeholder="A short intro — what makes you, you...">{{ old('biography', $profile->biography) }}</textarea>
                @error('biography')
                    <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Profile Prompts / Character Questions --}}
        <div class="card-y2k space-y-4">
            <div class="border-b border-y2k-violet/10 pb-3">
                <h2 class="font-subheader text-y2k text-base">Profile Prompts</h2>
                <p class="text-xs font-sans text-y2k-violet/50 mt-1">Answer some questions to show your personality</p>
            </div>

            @php
                $promptKeys = [
                    'win_me_over'  => 'The way to win me over is...',
                    'looking_for'  => "I'm looking for someone who...",
                    'unusual'      => 'Something unusual about me is...',
                    'love_talking' => 'I love talking about...',
                    'best_day'     => 'My ideal day looks like...',
                ];
                $saved = $profile->prompts ?? [];
            @endphp

            @foreach($promptKeys as $key => $question)
                <div x-data="{ count: {{ strlen(old('prompts.'.$key, $saved[$key] ?? '')) }} }">
                    <label class="block text-sm font-subheader text-y2k-violet mb-1">
                        {{ $question }}
                        <span class="text-y2k-violet/40 font-sans font-normal text-xs"
                              x-text="'(' + count + '/200)'"></span>
                    </label>
                    <textarea name="prompts[{{ $key }}]"
                              maxlength="200" rows="2"
                              x-on:input="count = $el.value.length"
                              class="input-y2k resize-none text-sm"
                              placeholder="...">{{ old('prompts.'.$key, $saved[$key] ?? '') }}</textarea>
                    @error('prompts.'.$key)
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach
        </div>

        {{-- Personality & Matching --}}
        <div class="card-y2k space-y-5">
            <h2 class="font-subheader text-y2k text-base border-b border-y2k-violet/10 pb-3">Personality & Matching</h2>

            {{-- MBTI --}}
            <div>
                <label for="mbti_id" class="block text-sm font-subheader text-y2k-violet mb-1">MBTI Type</label>
                <select id="mbti_id" name="mbti_id" class="input-y2k cursor-pointer">
                    <option value="">— Not set —</option>
                    @foreach($mbtiTypes as $mbti)
                        <option value="{{ $mbti->id }}"
                            {{ old('mbti_id', $profile->mbti_id) == $mbti->id ? 'selected' : '' }}>
                            {{ $mbti->type }}
                        </option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-y2k-violet/50 font-sans">
                    Or <a href="{{ route('hub.profile.mbti') }}" class="text-y2k-violet hover:text-y2k underline">take the MBTI quiz →</a>
                </p>
            </div>

            {{-- Horoscope Sign --}}
            <div>
                <label for="horoscope_sign_id" class="block text-sm font-subheader text-y2k-violet mb-1">Sun Sign</label>
                <select id="horoscope_sign_id" name="horoscope_sign_id" class="input-y2k cursor-pointer">
                    <option value="">— Not set —</option>
                    @foreach($horoscopeSigns as $sign)
                        <option value="{{ $sign->id }}"
                            {{ old('horoscope_sign_id', $profile->horoscope?->horoscope_sign?->id) == $sign->id ? 'selected' : '' }}>
                            {{ $sign->name }}
                        </option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-y2k-violet/50 font-sans">
                    Or <a href="{{ route('hub.profile.horoscope') }}" class="text-y2k-violet hover:text-y2k underline">generate your full birth chart →</a>
                </p>
            </div>

            {{-- Interests link --}}
            <div class="pt-1">
                <a href="{{ route('hub.profile.interests') }}"
                   class="flex items-center justify-between p-3 bg-y2k-violet/10 rounded-y2k border border-y2k-violet/20 hover:bg-y2k-violet/20 transition">
                    <div class="flex items-center gap-3">
                        <span class="text-xl">💫</span>
                        <div>
                            <p class="font-subheader text-y2k-violet text-sm">Manage Interests</p>
                            @php $count = $profile->interest_tags()->count(); @endphp
                            <p class="font-sans text-y2k-violet/50 text-xs">{{ $count > 0 ? $count.' selected' : 'None selected yet' }}</p>
                        </div>
                    </div>
                    <span class="text-y2k-violet/50 font-subheader text-sm">→</span>
                </a>
            </div>
        </div>

        {{-- What are you here for + relationship/friendship styles --}}
        <div class="card-y2k space-y-5"
             x-data="{ intention: '{{ old('connectify_intention', $profile->connectify_intention ?? 'both') }}' }">
            <h2 class="font-subheader text-y2k text-base border-b border-y2k-violet/10 pb-3">What are you here for?</h2>
            <p class="font-sans text-y2k-violet/70 text-sm -mt-2">Shown publicly on your profile.</p>

            <fieldset class="space-y-2">
                <legend class="sr-only">Connectify intention</legend>
                @foreach ([
                    'relationship' => ['label' => '💘 Relationship', 'hint' => 'You are looking for a romantic partner'],
                    'friendship'   => ['label' => '🤝 Friendship',   'hint' => 'You want to meet new friends'],
                    'both'         => ['label' => '✨ Both',          'hint' => 'Open to romance and friendship'],
                ] as $val => $meta)
                    <label class="flex items-start gap-3 rounded-y2k border border-white/30 bg-white/20 px-4 py-3 cursor-pointer transition hover:bg-white/30"
                           :class="intention === '{{ $val }}' ? 'border-y2k/60 bg-y2k/10' : ''">
                        <input type="radio" name="connectify_intention" value="{{ $val }}"
                               x-model="intention"
                               {{ old('connectify_intention', $profile->connectify_intention ?? 'both') === $val ? 'checked' : '' }}
                               class="mt-1 accent-y2k">
                        <span>
                            <span class="block font-subheader text-y2k text-sm">{{ $meta['label'] }}</span>
                            <span class="block font-sans text-y2k-violet/70 text-xs mt-0.5">{{ $meta['hint'] }}</span>
                        </span>
                    </label>
                @endforeach
                @error('connectify_intention')
                    <p class="text-sm text-red-700 font-subheader">{{ $message }}</p>
                @enderror
            </fieldset>

            {{-- Relationship preferences --}}
            <div x-show="intention === 'relationship' || intention === 'both'" x-transition class="space-y-5 pt-2">
                <h3 class="font-subheader text-y2k text-sm border-b border-y2k-violet/10 pb-2">Relationship preferences</h3>

                <fieldset class="space-y-2">
                    <legend class="block text-sm font-subheader text-y2k-violet mb-1">
                        Relationship structure <span class="text-y2k-pink">*</span>
                    </legend>
                    @foreach ([
                        '1' => ['label' => '💍 Monogamous',             'hint' => 'One partner at a time'],
                        '0' => ['label' => '🌈 Non-monogamous / open',  'hint' => 'Open to multiple connections'],
                    ] as $val => $meta)
                        <label class="flex items-start gap-3 rounded-y2k border border-white/30 bg-white/20 px-4 py-3 cursor-pointer transition hover:bg-white/30">
                            <input type="radio" name="is_monogamous" value="{{ $val }}"
                                   {{ old('is_monogamous', $profile->is_monogamous === null ? '' : ($profile->is_monogamous ? '1' : '0')) == $val ? 'checked' : '' }}
                                   class="mt-1 accent-y2k">
                            <span>
                                <span class="block font-subheader text-y2k text-sm">{{ $meta['label'] }}</span>
                                <span class="block font-sans text-y2k-violet/70 text-xs mt-0.5">{{ $meta['hint'] }}</span>
                            </span>
                        </label>
                    @endforeach
                    @error('is_monogamous')
                        <p class="text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </fieldset>

                <fieldset class="space-y-2">
                    <legend class="block text-sm font-subheader text-y2k-violet mb-1">
                        Relationship style <span class="text-y2k-pink">*</span>
                        <span class="font-sans text-y2k-violet/50 font-normal"> — select all that apply</span>
                    </legend>
                    @php $rsSelected = old('relationship_style', $profile->relationship_style ?? []); @endphp
                    @foreach ([
                        'long_term'        => ['label' => '🏡 Long-term',        'hint' => 'Looking for something serious'],
                        'short_term'       => ['label' => '🌸 Short-term',       'hint' => 'Casual, no pressure'],
                        'based_on_vibes'   => ['label' => '✨ Based on vibes',    'hint' => 'See where things go'],
                        'open_to_anything' => ['label' => '🎲 Open to anything', 'hint' => 'No expectations, just connection'],
                    ] as $val => $meta)
                        <label class="flex items-start gap-3 rounded-y2k border border-white/30 bg-white/20 px-4 py-3 cursor-pointer transition hover:bg-white/30">
                            <input type="checkbox" name="relationship_style[]" value="{{ $val }}"
                                   {{ in_array($val, $rsSelected) ? 'checked' : '' }}
                                   class="mt-1 accent-y2k">
                            <span>
                                <span class="block font-subheader text-y2k text-sm">{{ $meta['label'] }}</span>
                                <span class="block font-sans text-y2k-violet/70 text-xs mt-0.5">{{ $meta['hint'] }}</span>
                            </span>
                        </label>
                    @endforeach
                    @error('relationship_style')
                        <p class="text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </fieldset>
            </div>

            {{-- Friendship preferences --}}
            <div x-show="intention === 'friendship' || intention === 'both'" x-transition class="space-y-5 pt-2">
                <h3 class="font-subheader text-y2k text-sm border-b border-y2k-violet/10 pb-2">Friendship preferences</h3>

                <fieldset class="space-y-2">
                    <legend class="block text-sm font-subheader text-y2k-violet mb-1">
                        Friendship style <span class="text-y2k-pink">*</span>
                        <span class="font-sans text-y2k-violet/50 font-normal"> — select all that apply</span>
                    </legend>
                    @php $fsSelected = old('friendship_style', $profile->friendship_style ?? []); @endphp
                    @foreach ([
                        'long_friendship'   => ['label' => '🤝 Long-term friendship', 'hint' => 'Deep, lasting bonds'],
                        'activity_partners' => ['label' => '🎮 Activity partners',    'hint' => 'Shared hobbies and hangouts'],
                        'language_exchange' => ['label' => '🗣️ Language exchange',   'hint' => 'Learn together, grow together'],
                        'online_friends'    => ['label' => '💬 Online friends',       'hint' => 'Digital-first friendships are fine'],
                    ] as $val => $meta)
                        <label class="flex items-start gap-3 rounded-y2k border border-white/30 bg-white/20 px-4 py-3 cursor-pointer transition hover:bg-white/30">
                            <input type="checkbox" name="friendship_style[]" value="{{ $val }}"
                                   {{ in_array($val, $fsSelected) ? 'checked' : '' }}
                                   class="mt-1 accent-y2k">
                            <span>
                                <span class="block font-subheader text-y2k text-sm">{{ $meta['label'] }}</span>
                                <span class="block font-sans text-y2k-violet/70 text-xs mt-0.5">{{ $meta['hint'] }}</span>
                            </span>
                        </label>
                    @endforeach
                    @error('friendship_style')
                        <p class="text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </fieldset>
            </div>
        </div>

        {{-- Submit --}}
        <div class="pt-2">
            <button type="submit" class="btn-gradient w-full py-4 text-base">
                Save Profile
            </button>
        </div>

    </form>
</div>
@endsection
