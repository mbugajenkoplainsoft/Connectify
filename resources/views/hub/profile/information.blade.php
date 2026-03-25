@extends('layouts.app')

@section('title', __('ui.profile.info_title') . ' • ' . config('app.name'))
@push('head')
    <meta name="description" content="Manage your Connectify account information and password.">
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
        <h1 class="text-4xl font-header text-y2k drop-shadow-lg">{{ __('ui.profile.info_title') }}</h1>
        <p class="mt-2 font-subheader text-y2k-pink text-base">{{ __('ui.profile.info_subtitle') }}</p>
    </div>

    {{-- Success / Status Messages --}}
    @if(session('status') === 'information-updated')
        <div class="mb-6 p-4 card-y2k border-green-400/50 animate-shake" role="alert">
            <p class="font-subheader text-green-700">{{ __('ui.profile.info_success') }}</p>
        </div>
    @elseif(session('status') === 'password-updated')
        <div class="mb-6 p-4 card-y2k border-green-400/50 animate-shake" role="alert">
            <p class="font-subheader text-green-700">{{ __('ui.profile.password_updated') }}</p>
        </div>
    @endif

    {{-- ── Personal Information ─────────────────────────────── --}}
    <form action="{{ route('hub.profile.information.update') }}" method="POST"
          class="card-y2k space-y-5 animate-fade-in mb-6" style="animation-delay: 80ms">
        @csrf
        @method('PATCH')

        <h2 class="font-subheader text-y2k text-base border-b border-y2k-violet/10 pb-3">{{ __('ui.profile.section_account') }}</h2>

        {{-- Email --}}
        <div>
            <label for="email" class="block text-sm font-subheader text-y2k-violet mb-1">
                {{ __('ui.auth.email') }} <span class="text-y2k-pink">*</span>
            </label>
            <input type="email" id="email" name="email"
                   value="{{ old('email', $user->email) }}"
                   required
                   class="input-y2k @error('email') border-red-400 @enderror">
            @error('email')
                <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
            @enderror
            @if($user->email_verified_at === null)
                <p class="mt-1 text-xs text-amber-600 font-sans">{{ __('ui.profile.email_not_verified') }}</p>
            @endif
        </div>

        {{-- Birthdate --}}
        <div>
            <label for="birthdate" class="block text-sm font-subheader text-y2k-violet mb-1">
                {{ __('ui.profile.date_of_birth') }} <span class="text-y2k-pink">*</span>
            </label>
            <input type="date" id="birthdate" name="birthdate"
                   value="{{ old('birthdate', $profile->birthdate?->format('Y-m-d')) }}"
                   max="{{ date('Y-m-d', strtotime('-13 years')) }}"
                   required
                   class="input-y2k @error('birthdate') border-red-400 @enderror">
            @error('birthdate')
                <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
            @enderror
                <p class="mt-1 text-xs text-y2k-violet/50 font-sans">{{ __('ui.profile.birthdate_age_hint') }}</p>
        </div>

        {{-- Gender --}}
        <div>
            <label class="block text-sm font-subheader text-y2k-violet mb-2">
                {{ __('ui.profile.gender') }} <span class="text-y2k-pink">*</span>
            </label>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                @foreach([0 => __('ui.profile.gender_no_say'), 1 => __('ui.profile.gender_man'), 2 => __('ui.profile.gender_woman'), 3 => __('ui.profile.gender_nonbinary')] as $val => $label)
                    <label class="relative cursor-pointer">
                        <input type="radio" name="gender" value="{{ $val }}"
                               {{ old('gender', $profile->gender) == $val ? 'checked' : '' }}
                               class="sr-only peer">
                        <span class="block text-center py-2 px-3 text-sm font-subheader rounded-y2k border-2 border-y2k-violet/20
                                     peer-checked:border-y2k peer-checked:bg-y2k/10 peer-checked:text-y2k
                                     text-y2k-violet/60 bg-white/30 hover:border-y2k-violet/40 transition">
                            {{ $label }}
                        </span>
                    </label>
                @endforeach
            </div>
            @error('gender')
                <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="btn-gradient w-full py-3 text-sm">
            {{ __('ui.profile.save_account_info') }}
        </button>
    </form>

    {{-- ── Change Password ──────────────────────────────────── --}}
    <form action="{{ route('hub.profile.password.update') }}" method="POST"
          class="card-y2k space-y-5 animate-fade-in" style="animation-delay: 160ms">
        @csrf
        @method('PATCH')

        <h2 class="font-subheader text-y2k text-base border-b border-y2k-violet/10 pb-3">{{ __('ui.profile.section_password') }}</h2>

        <div>
            <label for="current_password" class="block text-sm font-subheader text-y2k-violet mb-1">
                {{ __('ui.profile.current_password') }} <span class="text-y2k-pink">*</span>
            </label>
            <input type="password" id="current_password" name="current_password" required
                   autocomplete="current-password"
                   class="input-y2k @error('current_password') border-red-400 @enderror">
            @error('current_password')
                <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-subheader text-y2k-violet mb-1">
                {{ __('ui.profile.new_password') }} <span class="text-y2k-pink">*</span>
            </label>
            <input type="password" id="password" name="password" required
                   autocomplete="new-password"
                   minlength="8"
                   class="input-y2k @error('password') border-red-400 @enderror">
            @error('password')
                <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
            @enderror
                <p class="mt-1 text-xs text-y2k-violet/50 font-sans">{{ __('ui.profile.password_min_hint') }}</p>
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-subheader text-y2k-violet mb-1">
                {{ __('ui.profile.confirm_password') }} <span class="text-y2k-pink">*</span>
            </label>
            <input type="password" id="password_confirmation" name="password_confirmation" required
                   autocomplete="new-password"
                   class="input-y2k">
        </div>

        <button type="submit" class="btn-gradient w-full py-3 text-sm">
            {{ __('ui.profile.save_password') }}
        </button>
    </form>

</div>
@endsection
