@extends('layouts.app')

@section('title', 'Settings • ' . config('app.name'))
@push('head')
    <meta name="description" content="Manage privacy, accessibility, and account controls for your Connectify profile.">
@endpush

@section('body-classes', 'relative')
@section('wrapper-classes', 'min-h-screen py-10 px-4 sm:px-6 lg:px-8 relative overflow-hidden')

@section('content')
<main class="max-w-3xl mx-auto relative z-10" aria-labelledby="settings-title">
    <a href="{{ route('hub.profile.index') }}"
       class="inline-flex items-center gap-2 font-subheader text-y2k-violet/80 hover:text-y2k text-sm mb-8 transition-colors">
        ← Back to Profile
    </a>

    <header class="text-center mb-10 animate-fade-in">
        <h1 id="settings-title" class="text-4xl font-header text-y2k drop-shadow-lg">SETTINGS</h1>
        <p class="mt-2 font-subheader text-y2k-pink text-base">Privacy controls, accessibility options, and account actions</p>
    </header>

    @if(session('status') === 'settings-updated')
        <div class="mb-6 p-4 card-y2k border-green-400/50" role="status" aria-live="polite">
            <p class="font-subheader text-green-700">Settings saved successfully.</p>
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 p-4 card-y2k border-red-400/50" role="alert">
            <p class="font-subheader text-red-700">Please review the highlighted fields and try again.</p>
        </div>
    @endif

    <form action="{{ route('hub.profile.settings.update') }}" method="POST"
          class="card-y2k space-y-8 animate-fade-in" style="animation-delay: 80ms">
        @csrf
        @method('PATCH')

        <section aria-labelledby="accessibility-heading" class="space-y-5">
            <div class="border-b border-y2k-violet/10 pb-3">
                <h2 id="accessibility-heading" class="font-subheader text-y2k text-lg">Accessibility</h2>
                <p class="font-sans text-y2k-violet/70 text-sm mt-1">These settings apply to the app interface as soon as you save them.</p>
            </div>

            <fieldset class="space-y-4">
                <legend class="sr-only">Accessibility toggles</legend>

                @foreach ([
                    'dark_mode' => ['label' => 'Dark mode', 'hint' => 'Use a darker interface palette across the app.'],
                    'high_contrast' => ['label' => 'High contrast', 'hint' => 'Increase separation between text, surfaces, and borders.'],
                    'reduce_motion' => ['label' => 'Reduce motion', 'hint' => 'Minimise animations, transitions, and moving backgrounds.'],
                ] as $field => $meta)
                    <label for="{{ $field }}" class="flex items-start justify-between gap-4 rounded-y2k border border-white/30 bg-white/20 px-4 py-4">
                        <span>
                            <span class="block font-subheader text-y2k text-sm">{{ $meta['label'] }}</span>
                            <span class="mt-1 block font-sans text-y2k-violet/70 text-sm">{{ $meta['hint'] }}</span>
                        </span>
                        <input id="{{ $field }}" name="{{ $field }}" type="checkbox" value="1"
                               {{ old($field, $settings->{$field}) ? 'checked' : '' }}
                               class="mt-1 h-5 w-5 rounded border-y2k-violet/40 text-y2k focus:ring-y2k">
                    </label>
                @endforeach
            </fieldset>

            <div>
                <label for="font_size" class="block text-sm font-subheader text-y2k-violet mb-2">Font size</label>
                <select id="font_size" name="font_size" class="input-y2k @error('font_size') border-red-400 @enderror">
                    @foreach (['sm' => 'Small', 'md' => 'Medium', 'lg' => 'Large', 'xl' => 'Extra large'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('font_size', $settings->font_size) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('font_size')
                    <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                @enderror
            </div>
        </section>

        <section aria-labelledby="privacy-heading" class="space-y-5">
            <div class="border-b border-y2k-violet/10 pb-3">
                <h2 id="privacy-heading" class="font-subheader text-y2k text-lg">Privacy</h2>
                <p class="font-sans text-y2k-violet/70 text-sm mt-1">Control who can see your profile and which data actions remain available.</p>
            </div>

            <fieldset class="space-y-3">
                <legend class="block text-sm font-subheader text-y2k-violet mb-2">Profile visibility</legend>
                @foreach ([
                    'public' => 'Visible in matching and profile views.',
                    'matches_only' => 'Only visible to existing match relationships and explicit relationship contexts.',
                    'private' => 'Hidden from matching, waiting discovery, and normal profile views.',
                ] as $value => $hint)
                    <label for="profile_visibility_{{ $value }}" class="flex items-start gap-3 rounded-y2k border border-white/30 bg-white/20 px-4 py-4">
                        <input id="profile_visibility_{{ $value }}" type="radio" name="profile_visibility" value="{{ $value }}"
                               {{ old('profile_visibility', $settings->profile_visibility) === $value ? 'checked' : '' }}
                               class="mt-1 h-4 w-4 border-y2k-violet/40 text-y2k focus:ring-y2k">
                        <span>
                            <span class="block font-subheader text-y2k text-sm">{{ ucfirst(str_replace('_', ' ', $value)) }}</span>
                            <span class="mt-1 block font-sans text-y2k-violet/70 text-sm">{{ $hint }}</span>
                        </span>
                    </label>
                @endforeach
                @error('profile_visibility')
                    <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                @enderror
            </fieldset>

            <fieldset class="space-y-4">
                <legend class="sr-only">Privacy action toggles</legend>

                @foreach ([
                    'allow_data_export' => ['label' => 'Allow data export', 'hint' => 'Keep the self-service JSON export available.'],
                    'allow_profile_deactivation' => ['label' => 'Allow profile deactivation', 'hint' => 'Let this account be temporarily deactivated via the profile settings page.'],
                    'allow_profile_deletion' => ['label' => 'Allow profile deletion', 'hint' => 'Keep the permanent account deletion action available.'],
                ] as $field => $meta)
                    <label for="{{ $field }}" class="flex items-start justify-between gap-4 rounded-y2k border border-white/30 bg-white/20 px-4 py-4">
                        <span>
                            <span class="block font-subheader text-y2k text-sm">{{ $meta['label'] }}</span>
                            <span class="mt-1 block font-sans text-y2k-violet/70 text-sm">{{ $meta['hint'] }}</span>
                        </span>
                        <input id="{{ $field }}" name="{{ $field }}" type="checkbox" value="1"
                               {{ old($field, $settings->{$field}) ? 'checked' : '' }}
                               class="mt-1 h-5 w-5 rounded border-y2k-violet/40 text-y2k focus:ring-y2k">
                    </label>
                @endforeach
            </fieldset>
        </section>

        <button type="submit" class="btn-gradient w-full py-3 text-sm" aria-label="Save privacy and accessibility settings">
            Save Settings
        </button>
    </form>

    <section aria-labelledby="export-heading" class="mt-6 card-y2k animate-fade-in" style="animation-delay: 140ms">
        <h2 id="export-heading" class="font-subheader text-y2k text-lg mb-2">Data export</h2>
        <p class="font-sans text-y2k-violet/70 text-sm mb-4">Download a JSON export of your account, profile, settings, matches, conversations, and messages.</p>
        @if($settings->allow_data_export)
            <a href="{{ route('hub.profile.settings.export') }}" class="btn-gradient inline-flex items-center justify-center px-6 py-2 text-sm">
                Download JSON export
            </a>
        @else
            <p class="font-subheader text-y2k-violet/60 text-sm">Data export is currently disabled for this account.</p>
        @endif
    </section>

    <section aria-labelledby="danger-heading" class="mt-6 card-y2k animate-fade-in" style="animation-delay: 200ms">
        <h2 id="danger-heading" class="font-subheader text-red-600 text-lg mb-2">Danger zone</h2>
        <p class="font-sans text-y2k-violet/70 text-sm mb-6">Use these actions carefully. Deactivation signs you out and blocks future logins until support re-enables access. Deletion permanently removes the account.</p>

        <div class="grid gap-6 md:grid-cols-2">
            <form action="{{ route('hub.profile.settings.deactivate') }}" method="POST" class="space-y-3 rounded-y2k border border-red-300/40 p-4">
                @csrf
                <div>
                    <h3 class="font-subheader text-red-600 text-sm">Deactivate account</h3>
                    <p class="font-sans text-y2k-violet/70 text-sm mt-1">Temporarily disable access to this account.</p>
                </div>
                @if($settings->allow_profile_deactivation)
                    <div>
                        <label for="deactivate_password" class="block text-sm font-subheader text-y2k-violet mb-1">Current password</label>
                        <input id="deactivate_password" type="password" name="current_password"
                               class="input-y2k @error('current_password') border-red-400 @enderror"
                               autocomplete="current-password" required>
                        @error('current_password')
                            <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="w-full rounded-y2k border border-red-500/40 px-4 py-2 font-subheader text-red-600 transition hover:bg-red-50/60">
                        Deactivate account
                    </button>
                @else
                    <p class="font-subheader text-y2k-violet/60 text-sm">Profile deactivation is disabled for this account.</p>
                @endif
            </form>

            <form method="POST" action="{{ route('profile.destroy') }}" class="space-y-3 rounded-y2k border border-red-300/40 p-4">
                @csrf
                @method('DELETE')
                <div>
                    <h3 class="font-subheader text-red-600 text-sm">Delete account</h3>
                    <p class="font-sans text-y2k-violet/70 text-sm mt-1">Permanently remove your account and associated data.</p>
                </div>
                @if($settings->allow_profile_deletion)
                    <div>
                        <label for="delete_password" class="block text-sm font-subheader text-y2k-violet mb-1">Current password</label>
                        <input id="delete_password" type="password" name="password"
                               class="input-y2k @error('password', 'userDeletion') border-red-400 @enderror"
                               autocomplete="current-password" required>
                        @error('password', 'userDeletion')
                            <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="w-full rounded-y2k border border-red-500/40 px-4 py-2 font-subheader text-red-600 transition hover:bg-red-50/60">
                        Delete account permanently
                    </button>
                @else
                    <p class="font-subheader text-y2k-violet/60 text-sm">Profile deletion is disabled for this account.</p>
                @endif
            </form>
        </div>
    </section>
</main>
@endsection
