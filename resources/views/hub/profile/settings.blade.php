@extends('layouts.app')

@section('title', __('ui.settings.title') . ' â€¢ ' . config('app.name'))
@push('head')
    <meta name="description" content="Manage privacy, accessibility, and account controls for your Connectify profile.">
@endpush

@section('body-classes', 'relative')
@section('wrapper-classes', 'min-h-screen py-10 px-4 sm:px-6 lg:px-8 relative overflow-hidden')

@section('content')
<main class="max-w-3xl mx-auto relative z-10" aria-labelledby="settings-title">
    <a href="{{ route('hub.profile.index') }}"
       class="inline-flex items-center gap-2 font-subheader text-y2k-violet/80 hover:text-y2k text-sm mb-8 transition-colors">
        {{ __('ui.common.back_to_profile') }}
    </a>

    <header class="text-center mb-10 animate-fade-in">
        <h1 id="settings-title" class="text-4xl font-header text-y2k drop-shadow-lg">{{ __('ui.settings.title') }}</h1>
        <p class="mt-2 font-subheader text-y2k-pink text-base">{{ __('ui.settings.subtitle') }}</p>
    </header>

    @if(session('status') === 'settings-updated')
        <div class="mb-6 p-4 card-y2k border-green-400/50" role="status" aria-live="polite">
            <p class="font-subheader text-green-700">{{ __('ui.settings.saved') }}</p>
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 p-4 card-y2k border-red-400/50" role="alert">
            <p class="font-subheader text-red-700">{{ __('ui.common.error_review') }}</p>
        </div>
    @endif

    <form action="{{ route('hub.profile.settings.update') }}" method="POST"
          class="card-y2k space-y-8 animate-fade-in" style="animation-delay: 80ms">
        @csrf
        @method('PATCH')

        {{-- Accessibility --}}
        <section aria-labelledby="accessibility-heading" class="space-y-5">
            <div class="border-b border-y2k-violet/10 pb-3">
                <h2 id="accessibility-heading" class="font-subheader text-y2k text-lg">{{ __('ui.settings.section_accessibility') }}</h2>
                <p class="font-sans text-y2k-violet/70 text-sm mt-1">{{ __('ui.settings.accessibility_hint') }}</p>
            </div>

            <fieldset class="space-y-4">
                <legend class="sr-only">{{ __('ui.settings.section_accessibility') }}</legend>

                @foreach ([
                    'dark_mode'     => ['label_key' => 'ui.settings.dark_mode',     'hint_key' => 'ui.settings.dark_mode_hint'],
                    'high_contrast' => ['label_key' => 'ui.settings.high_contrast',  'hint_key' => 'ui.settings.high_contrast_hint'],
                    'reduce_motion' => ['label_key' => 'ui.settings.reduce_motion',  'hint_key' => 'ui.settings.reduce_motion_hint'],
                ] as $field => $meta)
                    <label for="{{ $field }}" class="flex items-start justify-between gap-4 rounded-y2k border border-white/30 bg-white/20 px-4 py-4">
                        <span>
                            <span class="block font-subheader text-y2k text-sm">{{ __($meta['label_key']) }}</span>
                            <span class="mt-1 block font-sans text-y2k-violet/70 text-sm">{{ __($meta['hint_key']) }}</span>
                        </span>
                        <input id="{{ $field }}" name="{{ $field }}" type="checkbox" value="1"
                               {{ old($field, $settings->{$field}) ? 'checked' : '' }}
                               class="mt-1 h-5 w-5 rounded border-y2k-violet/40 text-y2k focus:ring-y2k">
                    </label>
                @endforeach
            </fieldset>

            <div>
                <label for="font_size" class="block text-sm font-subheader text-y2k-violet mb-2">{{ __('ui.settings.font_size') }}</label>
                <select id="font_size" name="font_size" class="input-y2k @error('font_size') border-red-400 @enderror">
                    @foreach ([
                        'sm' => __('ui.settings.font_sm'),
                        'md' => __('ui.settings.font_md'),
                        'lg' => __('ui.settings.font_lg'),
                        'xl' => __('ui.settings.font_xl'),
                    ] as $value => $label)
                        <option value="{{ $value }}" @selected(old('font_size', $settings->font_size) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('font_size')
                    <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                @enderror
            </div>
        </section>

        {{-- Language --}}
        <section aria-labelledby="language-heading" class="space-y-5">
            <div class="border-b border-y2k-violet/10 pb-3">
                <h2 id="language-heading" class="font-subheader text-y2k text-lg">{{ __('ui.settings.section_language') }}</h2>
                <p class="font-sans text-y2k-violet/70 text-sm mt-1">{{ __('ui.settings.language_hint') }}</p>
            </div>

            <div>
                <label for="locale" class="block text-sm font-subheader text-y2k-violet mb-2">{{ __('ui.settings.language_label') }}</label>
                <select id="locale" name="locale" class="input-y2k">
                    <option value="en" @selected(old('locale', $settings->locale ?? 'en') === 'en')>{{ __('ui.lang.english') }}</option>
                    <option value="de" @selected(old('locale', $settings->locale ?? 'en') === 'de')>{{ __('ui.lang.german') }}</option>
                </select>
            </div>
        </section>

        {{-- Privacy --}}
        <section aria-labelledby="privacy-heading" class="space-y-5">
            <div class="border-b border-y2k-violet/10 pb-3">
                <h2 id="privacy-heading" class="font-subheader text-y2k text-lg">{{ __('ui.settings.section_privacy') }}</h2>
                <p class="font-sans text-y2k-violet/70 text-sm mt-1">{{ __('ui.settings.privacy_hint') }}</p>
            </div>

            <fieldset class="space-y-3">
                <legend class="block text-sm font-subheader text-y2k-violet mb-2">{{ __('ui.settings.visibility_label') }}</legend>
                @foreach ([
                    'public'       => ['label_key' => 'ui.settings.visibility_public',  'hint_key' => 'ui.settings.visibility_public_hint'],
                    'matches_only' => ['label_key' => 'ui.settings.visibility_matches', 'hint_key' => 'ui.settings.visibility_matches_hint'],
                    'private'      => ['label_key' => 'ui.settings.visibility_private', 'hint_key' => 'ui.settings.visibility_private_hint'],
                ] as $value => $meta)
                    <label for="profile_visibility_{{ $value }}" class="flex items-start gap-3 rounded-y2k border border-white/30 bg-white/20 px-4 py-4">
                        <input id="profile_visibility_{{ $value }}" type="radio" name="profile_visibility" value="{{ $value }}"
                               {{ old('profile_visibility', $settings->profile_visibility) === $value ? 'checked' : '' }}
                               class="mt-1 h-4 w-4 border-y2k-violet/40 text-y2k focus:ring-y2k">
                        <span>
                            <span class="block font-subheader text-y2k text-sm">{{ __($meta['label_key']) }}</span>
                            <span class="mt-1 block font-sans text-y2k-violet/70 text-sm">{{ __($meta['hint_key']) }}</span>
                        </span>
                    </label>
                @endforeach
                @error('profile_visibility')
                    <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                @enderror
            </fieldset>

            <fieldset class="space-y-4">
                <legend class="sr-only">{{ __('ui.settings.section_privacy') }}</legend>

                @foreach ([
                    'allow_data_export'          => ['label_key' => 'ui.settings.allow_data_export',  'hint_key' => 'ui.settings.allow_data_export_hint'],
                    'allow_profile_deactivation' => ['label_key' => 'ui.settings.allow_deactivation', 'hint_key' => 'ui.settings.allow_deactivation_hint'],
                    'allow_profile_deletion'     => ['label_key' => 'ui.settings.allow_deletion',     'hint_key' => 'ui.settings.allow_deletion_hint'],
                ] as $field => $meta)
                    <label for="{{ $field }}" class="flex items-start justify-between gap-4 rounded-y2k border border-white/30 bg-white/20 px-4 py-4">
                        <span>
                            <span class="block font-subheader text-y2k text-sm">{{ __($meta['label_key']) }}</span>
                            <span class="mt-1 block font-sans text-y2k-violet/70 text-sm">{{ __($meta['hint_key']) }}</span>
                        </span>
                        <input id="{{ $field }}" name="{{ $field }}" type="checkbox" value="1"
                               {{ old($field, $settings->{$field}) ? 'checked' : '' }}
                               class="mt-1 h-5 w-5 rounded border-y2k-violet/40 text-y2k focus:ring-y2k">
                    </label>
                @endforeach
            </fieldset>
        </section>

        <button type="submit" class="btn-gradient w-full py-3 text-sm" aria-label="{{ __('ui.settings.save_settings') }}">
            {{ __('ui.settings.save_settings') }}
        </button>
    </form>

    <section aria-labelledby="export-heading" class="mt-6 card-y2k animate-fade-in" style="animation-delay: 140ms">
        <h2 id="export-heading" class="font-subheader text-y2k text-lg mb-2">{{ __('ui.settings.section_export') }}</h2>
        <p class="font-sans text-y2k-violet/70 text-sm mb-4">{{ __('ui.settings.export_hint') }}</p>
        @if($settings->allow_data_export)
            <a href="{{ route('hub.profile.settings.export') }}" class="btn-gradient inline-flex items-center justify-center px-6 py-2 text-sm">
                {{ __('ui.settings.export_btn') }}
            </a>
        @else
            <p class="font-subheader text-y2k-violet/60 text-sm">{{ __('ui.settings.export_disabled') }}</p>
        @endif
    </section>

    <section aria-labelledby="danger-heading" class="mt-6 card-y2k animate-fade-in" style="animation-delay: 200ms">
        <h2 id="danger-heading" class="font-subheader text-red-600 text-lg mb-2">{{ __('ui.settings.section_danger') }}</h2>
        <p class="font-sans text-y2k-violet/70 text-sm mb-6">{{ __('ui.settings.danger_hint') }}</p>

        <div class="grid gap-6 md:grid-cols-2">
            <form action="{{ route('hub.profile.settings.deactivate') }}" method="POST" class="space-y-3 rounded-y2k border border-red-300/40 p-4">
                @csrf
                <div>
                    <h3 class="font-subheader text-red-600 text-sm">{{ __('ui.settings.deactivate_title') }}</h3>
                    <p class="font-sans text-y2k-violet/70 text-sm mt-1">{{ __('ui.settings.deactivate_hint') }}</p>
                </div>
                @if($settings->allow_profile_deactivation)
                    <div>
                        <label for="deactivate_password" class="block text-sm font-subheader text-y2k-violet mb-1">{{ __('ui.profile.current_password') }}</label>
                        <input id="deactivate_password" type="password" name="current_password"
                               class="input-y2k @error('current_password') border-red-400 @enderror"
                               autocomplete="current-password" required>
                        @error('current_password')
                            <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="w-full rounded-y2k border border-red-500/40 px-4 py-2 font-subheader text-red-600 transition hover:bg-red-50/60">
                        {{ __('ui.settings.deactivate_btn') }}
                    </button>
                @else
                    <p class="font-subheader text-y2k-violet/60 text-sm">{{ __('ui.settings.deactivate_disabled') }}</p>
                @endif
            </form>

            <form method="POST" action="{{ route('profile.destroy') }}" class="space-y-3 rounded-y2k border border-red-300/40 p-4">
                @csrf
                @method('DELETE')
                <div>
                    <h3 class="font-subheader text-red-600 text-sm">{{ __('ui.settings.delete_title') }}</h3>
                    <p class="font-sans text-y2k-violet/70 text-sm mt-1">{{ __('ui.settings.delete_hint') }}</p>
                </div>
                @if($settings->allow_profile_deletion)
                    <div>
                        <label for="delete_password" class="block text-sm font-subheader text-y2k-violet mb-1">{{ __('ui.profile.current_password') }}</label>
                        <input id="delete_password" type="password" name="password"
                               class="input-y2k @error('password', 'userDeletion') border-red-400 @enderror"
                               autocomplete="current-password" required>
                        @error('password', 'userDeletion')
                            <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="w-full rounded-y2k border border-red-500/40 px-4 py-2 font-subheader text-red-600 transition hover:bg-red-50/60">
                        {{ __('ui.settings.delete_btn') }}
                    </button>
                @else
                    <p class="font-subheader text-y2k-violet/60 text-sm">{{ __('ui.settings.delete_disabled') }}</p>
                @endif
            </form>
        </div>
    </section>
</main>
@endsection
