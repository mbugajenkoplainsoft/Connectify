@extends('layouts.app')

@section('title', __('ui.profile.edit_title') . ' • ' . config('app.name'))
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
        {{ __('ui.common.back_to_profile') }}
    </a>

    {{-- Header --}}
    <div class="text-center mb-10 animate-fade-in">
        <h1 class="text-4xl font-header text-y2k drop-shadow-lg">{{ __('ui.profile.edit_title') }}</h1>
        <p class="mt-2 font-subheader text-y2k-pink text-base">{{ __('ui.profile.edit_subtitle') }}</p>
    </div>

    {{-- Success --}}
    @if(session('status') === 'profile-updated')
        <div class="mb-6 p-4 card-y2k border-green-400/50 animate-fade-in" role="alert">
            <p class="font-subheader text-green-700">{{ __('ui.profile.edit_success') }}</p>
        </div>
    @endif

    <form action="{{ route('hub.profile.edit.update') }}" method="POST"
          class="space-y-6 animate-fade-in" style="animation-delay: 80ms">
        @csrf
        @method('PATCH')

        {{-- Display Name + Username --}}
        <div class="card-y2k space-y-5">
            <h2 class="font-subheader text-y2k text-base border-b border-y2k-violet/10 pb-3">{{ __('ui.profile.section_identity') }}</h2>

            <div>
                <label for="display_name" class="block text-sm font-subheader text-y2k-violet mb-1">
                    {{ __('ui.profile.display_name') }} <span class="text-y2k-pink">*</span>
                </label>
                <input type="text" id="display_name" name="display_name"
                       value="{{ old('display_name', $profile->display_name) }}"
                       maxlength="25" required
                       class="input-y2k @error('display_name') border-red-400 @enderror"
                       placeholder="{{ __('ui.profile.display_name_ph') }}">
                @error('display_name')
                    <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                @enderror
                <p class="mt-1 text-xs text-y2k-violet/50 font-sans">{{ __('ui.profile.display_name_hint') }}</p>
            </div>

            <div>
                <label for="username" class="block text-sm font-subheader text-y2k-violet mb-1">
                    {{ __('ui.profile.username') }} <span class="text-y2k-pink">*</span>
                </label>
                <div class="relative">
                    <span class="absolute left-4 top-1/2 -translate-y-1/2 font-subheader text-y2k-violet/50 text-sm">@</span>
                    <input type="text" id="username" name="username"
                           value="{{ old('username', $profile->username) }}"
                           maxlength="20" required
                           class="input-y2k pl-8 @error('username') border-red-400 @enderror"
                           placeholder="{{ __('ui.profile.username_ph') }}">
                </div>
                @error('username')
                    <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                @enderror
                <p class="mt-1 text-xs text-y2k-violet/50 font-sans">{{ __('ui.profile.username_hint') }}</p>
            </div>

            <div>
                <label for="pronouns" class="block text-sm font-subheader text-y2k-violet mb-1">{{ __('ui.profile.pronouns') }}</label>
                <input type="text" id="pronouns" name="pronouns"
                       value="{{ old('pronouns', $profile->pronouns) }}"
                       maxlength="100"
                       class="input-y2k @error('pronouns') border-red-400 @enderror"
                       placeholder="{{ __('ui.profile.pronouns_ph') }}">
                @error('pronouns')
                    <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="location" class="block text-sm font-subheader text-y2k-violet mb-1">{{ __('ui.profile.location') }}</label>
                <input type="text" id="location" name="location"
                       value="{{ old('location', $profile->location) }}"
                       maxlength="100"
                       class="input-y2k @error('location') border-red-400 @enderror"
                       placeholder="{{ __('ui.profile.location_ph') }}">
                @error('location')
                    <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Biography --}}
        <div class="card-y2k space-y-3">
            <h2 class="font-subheader text-y2k text-base border-b border-y2k-violet/10 pb-3">{{ __('ui.profile.section_about') }}</h2>
            <div x-data="{ count: {{ strlen(old('biography', $profile->biography ?? '')) }} }">
                <label for="biography" class="block text-sm font-subheader text-y2k-violet mb-1">
                    {{ __('ui.profile.bio') }}
                    <span class="text-y2k-violet/40 font-sans font-normal"
                          x-text="'(' + count + '/100)'"></span>
                </label>
                <textarea id="biography" name="biography"
                          maxlength="100" rows="3"
                          x-on:input="count = $el.value.length"
                          class="input-y2k resize-none @error('biography') border-red-400 @enderror"
                          placeholder="{{ __('ui.profile.bio_ph') }}">{{ old('biography', $profile->biography) }}</textarea>
                @error('biography')
                    <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Profile Prompts / Character Questions --}}
        <div class="card-y2k space-y-4">
            <div class="border-b border-y2k-violet/10 pb-3">
                <h2 class="font-subheader text-y2k text-base">{{ __('ui.profile.section_prompts') }}</h2>
                <p class="text-xs font-sans text-y2k-violet/50 mt-1">{{ __('ui.profile.section_prompts_hint') }}</p>
            </div>

            @php
                $promptKeys = [
                    'win_me_over'  => __('ui.profile.prompt_win_me_over'),
                    'looking_for'  => __('ui.profile.prompt_looking_for'),
                    'unusual'      => __('ui.profile.prompt_unusual'),
                    'love_talking' => __('ui.profile.prompt_love_talking'),
                    'best_day'     => __('ui.profile.prompt_best_day'),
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
            <h2 class="font-subheader text-y2k text-base border-b border-y2k-violet/10 pb-3">{{ __('ui.profile.section_personality') }}</h2>

            {{-- MBTI --}}
            <div>
                <label for="mbti_id" class="block text-sm font-subheader text-y2k-violet mb-1">{{ __('ui.profile.mbti_type') }}</label>
                <select id="mbti_id" name="mbti_id" class="input-y2k cursor-pointer">
                    <option value="">{{ __('ui.common.not_set') }}</option>
                    @foreach($mbtiTypes as $mbti)
                        <option value="{{ $mbti->id }}"
                            {{ old('mbti_id', $profile->mbti_id) == $mbti->id ? 'selected' : '' }}>
                            {{ $mbti->type }}
                        </option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-y2k-violet/50 font-sans">
                    Or <a href="{{ route('hub.profile.mbti') }}" class="text-y2k-violet hover:text-y2k underline">{{ __('ui.profile.mbti_quiz_link') }}</a>
                </p>
            </div>

            {{-- Horoscope Sign --}}
            <div>
                <label for="horoscope_sign_id" class="block text-sm font-subheader text-y2k-violet mb-1">{{ __('ui.profile.sun_sign') }}</label>
                <select id="horoscope_sign_id" name="horoscope_sign_id" class="input-y2k cursor-pointer">
                    <option value="">{{ __('ui.common.not_set') }}</option>
                    @foreach($horoscopeSigns as $sign)
                        <option value="{{ $sign->id }}"
                            {{ old('horoscope_sign_id', $profile->horoscope?->horoscope_sign?->id) == $sign->id ? 'selected' : '' }}>
                            {{ $sign->name }}
                        </option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-y2k-violet/50 font-sans">
                    Or <a href="{{ route('hub.profile.horoscope') }}" class="text-y2k-violet hover:text-y2k underline">{{ __('ui.profile.birth_chart_link') }}</a>
                </p>
            </div>

            {{-- Interests link --}}
            <div class="pt-1">
                <a href="{{ route('hub.profile.interests') }}"
                   class="flex items-center justify-between p-3 bg-y2k-violet/10 rounded-y2k border border-y2k-violet/20 hover:bg-y2k-violet/20 transition">
                    <div class="flex items-center gap-3">
                        <span class="text-xl">💫</span>
                        <div>
                            <p class="font-subheader text-y2k-violet text-sm">{{ __('ui.profile.manage_interests') }}</p>
                            @php $count = $profile->interest_tags()->count(); @endphp
                            <p class="font-sans text-y2k-violet/50 text-xs">{{ $count > 0 ? __('ui.common.selected', ['count' => $count]) : __('ui.profile.none_selected') }}</p>
                        </div>
                    </div>
                    <span class="text-y2k-violet/50 font-subheader text-sm">→</span>
                </a>
            </div>

            @php $editIntention = $profile->connectify_intention ?? null; @endphp

            @if(in_array($editIntention, ['relationship', 'both']))
                {{-- Relationship structure --}}
                <fieldset class="space-y-2 pt-1">
                    <legend class="block text-sm font-subheader text-y2k-violet mb-1">
                        {{ __('ui.profile.rel_structure') }} <span class="text-y2k-pink">*</span>
                    </legend>
                    @foreach ([
                        '1' => ['label' => __('ui.profile.monogamous'),     'hint' => __('ui.profile.monogamous_hint')],
                        '0' => ['label' => __('ui.profile.non_monogamous'), 'hint' => __('ui.profile.non_monogamous_hint')],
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

                {{-- Relationship style --}}
                <fieldset class="space-y-2">
                    <legend class="block text-sm font-subheader text-y2k-violet mb-1">
                        {{ __('ui.profile.rel_style') }} <span class="text-y2k-pink">*</span>
                        <span class="font-sans text-y2k-violet/50 font-normal"> — {{ __('ui.profile.rel_style_hint') }}</span>
                    </legend>
                    @php $rsSelected = old('relationship_style', $profile->relationship_style ?? []); @endphp
                    @foreach ([
                        'long_term'        => ['label' => __('ui.profile.long_term'),       'hint' => __('ui.profile.long_term_hint')],
                        'short_term'       => ['label' => __('ui.profile.short_term'),      'hint' => __('ui.profile.short_term_hint')],
                        'based_on_vibes'   => ['label' => __('ui.profile.based_on_vibes'),  'hint' => __('ui.profile.based_on_vibes_hint')],
                        'open_to_anything' => ['label' => __('ui.profile.open_to_anything'),'hint' => __('ui.profile.open_to_anything_hint')],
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
            @endif

            @if(in_array($editIntention, ['friendship', 'both']))
                {{-- Friendship style --}}
                <fieldset class="space-y-2 pt-1">
                    <legend class="block text-sm font-subheader text-y2k-violet mb-1">
                        {{ __('ui.profile.friendship_style') }} <span class="text-y2k-pink">*</span>
                        <span class="font-sans text-y2k-violet/50 font-normal"> — {{ __('ui.profile.rel_style_hint') }}</span>
                    </legend>
                    @php $fsSelected = old('friendship_style', $profile->friendship_style ?? []); @endphp
                    @foreach ([
                        'long_friendship'   => ['label' => __('ui.profile.long_friendship'),   'hint' => __('ui.profile.long_friendship_hint')],
                        'activity_partners' => ['label' => __('ui.profile.activity_partners'),  'hint' => __('ui.profile.activity_partners_hint')],
                        'language_exchange' => ['label' => __('ui.profile.language_exchange'),  'hint' => __('ui.profile.language_exchange_hint')],
                        'online_friends'    => ['label' => __('ui.profile.online_friends'),     'hint' => __('ui.profile.online_friends_hint')],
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
            @endif

            @if(!$editIntention)
                <p class="font-sans text-y2k-violet/50 text-xs pt-1">
                    {!! __('ui.profile.set_preferences_first', ['link' => '<a href="'.route('hub.profile.preferences').'" class="text-y2k-violet hover:text-y2k underline">'.__('ui.profile.matching_preferences').'</a>']) !!}
                </p>
            @endif
        </div>

        {{-- Submit --}}
        <div class="pt-2">
            <button type="submit" class="btn-gradient w-full py-4 text-base">
                {{ __('ui.profile.save_profile') }}
            </button>
        </div>

    </form>
</div>
@endsection
