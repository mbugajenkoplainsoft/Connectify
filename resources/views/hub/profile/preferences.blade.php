@extends('layouts.app')

@section('title', __('ui.preferences.title') . ' • ' . config('app.name'))
@push('head')
    <meta name="description" content="Manage your connection preferences and what you're looking for on Connectify.">
@endpush

@section('body-classes', 'relative')
@section('wrapper-classes', 'min-h-screen py-10 px-4 sm:px-6 lg:px-8 relative overflow-hidden')

@section('content')
<main class="max-w-2xl mx-auto relative z-10" aria-labelledby="prefs-title">

    <a href="{{ route('hub.profile.index') }}"
       class="inline-flex items-center gap-2 font-subheader text-y2k-violet/80 hover:text-y2k text-sm mb-8 transition-colors">
        {{ __('ui.common.back_to_profile') }}
    </a>

    <header class="text-center mb-10 animate-fade-in">
        <h1 id="prefs-title" class="text-4xl font-header text-y2k drop-shadow-lg">{{ __('ui.preferences.title') }}</h1>
        <p class="mt-2 font-subheader text-y2k-pink text-base">{{ __('ui.preferences.subtitle') }}</p>
    </header>

    @if(session('status') === 'preferences-updated')
        <div class="mb-6 p-4 card-y2k border-green-400/50" role="status" aria-live="polite">
            <p class="font-subheader text-green-700">{{ __('ui.preferences.saved') }}</p>
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 p-4 card-y2k border-red-400/50" role="alert">
            <p class="font-subheader text-red-700">{{ __('ui.common.error_review') }}</p>
            @foreach ($errors->all() as $error)
                <p class="mt-1 text-sm text-red-600 font-sans">{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form action="{{ route('hub.profile.preferences.update') }}" method="POST"
          class="space-y-6 animate-fade-in" style="animation-delay: 80ms">
        @csrf
        @method('PATCH')

        {{-- What are you here for --}}
        <div class="card-y2k space-y-5"
             x-data="{
                 intention: '{{ old('connectify_intention', $profile->connectify_intention ?? 'both') }}',
                 filter: '{{ old('connection_filter', $settings->connection_filter ?? '') }}'
             }">
            <h2 class="font-subheader text-y2k text-base border-b border-y2k-violet/10 pb-3">{{ __('ui.preferences.intention_title') }}</h2>
            <p class="font-sans text-y2k-violet/70 text-sm -mt-2">{{ __('ui.preferences.subtitle') }}</p>

            <fieldset class="space-y-2">
                <legend class="sr-only">Connectify intention</legend>
                @foreach ([
                    'relationship' => ['label' => __('ui.preferences.intention_relationship'), 'hint' => __('ui.preferences.connection_type')],
                    'friendship'   => ['label' => __('ui.preferences.intention_friendship'),   'hint' => __('ui.preferences.connection_type')],
                    'both'         => ['label' => __('ui.preferences.intention_both'),         'hint' => __('ui.preferences.connection_type')],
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

            {{-- Who you see in matching --}}
            <fieldset class="space-y-2">
                <legend class="block text-sm font-subheader text-y2k-violet mb-1">{{ __('ui.preferences.connection_filter') }}</legend>

                <label class="flex items-start gap-3 rounded-y2k border border-white/30 bg-white/20 px-4 py-3 cursor-pointer transition hover:bg-white/30"
                       :class="filter === '' ? 'border-y2k/60 bg-y2k/10' : ''">
                    <input type="radio" name="connection_filter" value="" x-model="filter"
                           {{ old('connection_filter', $settings->connection_filter ?? '') === '' ? 'checked' : '' }}
                           class="mt-1 accent-y2k">
                    <span>
                        <span class="block font-subheader text-y2k text-sm">{{ __('ui.preferences.connection_interchangeable') }}</span>
                        <span class="block font-sans text-y2k-violet/70 text-xs mt-0.5">{{ __('ui.preferences.connection_interchangeable_hint') }}</span>
                    </span>
                </label>

                <label class="flex items-start gap-3 rounded-y2k border border-white/30 bg-white/20 px-4 py-3 cursor-pointer transition hover:bg-white/30"
                       :class="filter === 'exclusive' ? 'border-y2k/60 bg-y2k/10' : ''">
                    <input type="radio" name="connection_filter" value="exclusive" x-model="filter"
                           {{ old('connection_filter', $settings->connection_filter ?? '') === 'exclusive' ? 'checked' : '' }}
                           class="mt-1 accent-y2k">
                    <span>
                        <span class="block font-subheader text-y2k text-sm">{{ __('ui.preferences.connection_exclusive') }}</span>
                        <span class="block font-sans text-y2k-violet/70 text-xs mt-0.5">{{ __('ui.preferences.connection_exclusive_hint') }}</span>
                    </span>
                </label>

                @error('connection_filter')
                    <p class="text-sm text-red-700 font-subheader">{{ $message }}</p>
                @enderror
            </fieldset>
        </div>

        {{-- Who you're looking for --}}
        <div class="card-y2k space-y-5">
            <h2 class="font-subheader text-y2k text-base border-b border-y2k-violet/10 pb-3">{{ __('ui.preferences.preferred_genders') }}</h2>

            {{-- Preferred genders --}}
            <fieldset class="space-y-2">
                <legend class="block text-sm font-subheader text-y2k-violet mb-1">
                    {{ __('ui.preferences.preferred_genders') }} <span class="text-y2k-pink">*</span>
                    <span class="font-sans text-y2k-violet/50 font-normal"> — {{ __('ui.profile.rel_style_hint') }}</span>
                </legend>
                @php
                    $pgSelected = old('preferred_genders', $settings->preferred_genders ?? []);
                @endphp
                @foreach ([
                    'woman'      => ['label' => '👩 ' . __('ui.preferences.gender_woman')],
                    'man'        => ['label' => '👨 ' . __('ui.preferences.gender_man')],
                    'non_binary' => ['label' => '🧑 ' . __('ui.preferences.gender_nonbinary')],
                    'any'        => ['label' => '💫 ' . __('ui.preferences.gender_any')],
                ] as $val => $meta)
                    <label class="flex items-center gap-3 rounded-y2k border border-white/30 bg-white/20 px-4 py-3 cursor-pointer transition hover:bg-white/30">
                        <input type="checkbox" name="preferred_genders[]" value="{{ $val }}"
                               {{ in_array($val, $pgSelected) ? 'checked' : '' }}
                               class="accent-y2k">
                        <span class="font-subheader text-y2k text-sm">{{ $meta['label'] }}</span>
                    </label>
                @endforeach
                @error('preferred_genders')
                    <p class="text-sm text-red-700 font-subheader">{{ $message }}</p>
                @enderror
            </fieldset>


        </div>

        <div class="flex justify-end">
            <button type="submit"
                    class="btn-gradient px-8 py-3 font-subheader text-base">
                {{ __('ui.preferences.save_btn') }}
            </button>
        </div>
    </form>
</main>
@endsection
