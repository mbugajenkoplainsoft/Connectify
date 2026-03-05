@extends('layouts.app')

@section('title', 'Account Information • '.config('app.name'))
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
        ← Back to Profile
    </a>

    {{-- Header --}}
    <div class="text-center mb-10 animate-fade-in">
        <h1 class="text-4xl font-header text-y2k drop-shadow-lg">ACCOUNT INFO</h1>
        <p class="mt-2 font-subheader text-y2k-pink text-base">Personal details and security settings</p>
    </div>

    {{-- Success / Status Messages --}}
    @if(session('status') === 'information-updated')
        <div class="mb-6 p-4 card-y2k border-green-400/50 animate-shake" role="alert">
            <p class="font-subheader text-green-700">Account information updated!</p>
        </div>
    @elseif(session('status') === 'password-updated')
        <div class="mb-6 p-4 card-y2k border-green-400/50 animate-shake" role="alert">
            <p class="font-subheader text-green-700">Password changed successfully!</p>
        </div>
    @endif

    {{-- ── Personal Information ─────────────────────────────── --}}
    <form action="{{ route('hub.profile.information.update') }}" method="POST"
          class="card-y2k space-y-5 animate-fade-in mb-6" style="animation-delay: 80ms">
        @csrf
        @method('PATCH')

        <h2 class="font-subheader text-y2k text-base border-b border-y2k-violet/10 pb-3">Personal Information</h2>

        {{-- Email --}}
        <div>
            <label for="email" class="block text-sm font-subheader text-y2k-violet mb-1">
                Email Address <span class="text-y2k-pink">*</span>
            </label>
            <input type="email" id="email" name="email"
                   value="{{ old('email', $user->email) }}"
                   required
                   class="input-y2k @error('email') border-red-400 @enderror">
            @error('email')
                <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
            @enderror
            @if($user->email_verified_at === null)
                <p class="mt-1 text-xs text-amber-600 font-sans">Email not verified — check your inbox.</p>
            @endif
        </div>

        {{-- Birthdate --}}
        <div>
            <label for="birthdate" class="block text-sm font-subheader text-y2k-violet mb-1">
                Birthdate <span class="text-y2k-pink">*</span>
            </label>
            <input type="date" id="birthdate" name="birthdate"
                   value="{{ old('birthdate', $profile->birthdate?->format('Y-m-d')) }}"
                   max="{{ date('Y-m-d', strtotime('-13 years')) }}"
                   required
                   class="input-y2k @error('birthdate') border-red-400 @enderror">
            @error('birthdate')
                <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
            @enderror
            <p class="mt-1 text-xs text-y2k-violet/50 font-sans">Your age is shown publicly, not your exact date.</p>
        </div>

        {{-- Gender --}}
        <div>
            <label class="block text-sm font-subheader text-y2k-violet mb-2">
                Gender <span class="text-y2k-pink">*</span>
            </label>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                @foreach([0 => 'Prefer not to say', 1 => 'Male', 2 => 'Female', 3 => 'Non-binary'] as $val => $label)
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
            Save Information
        </button>
    </form>

    {{-- ── Change Password ──────────────────────────────────── --}}
    <form action="{{ route('hub.profile.password.update') }}" method="POST"
          class="card-y2k space-y-5 animate-fade-in" style="animation-delay: 160ms">
        @csrf
        @method('PATCH')

        <h2 class="font-subheader text-y2k text-base border-b border-y2k-violet/10 pb-3">Change Password</h2>

        <div>
            <label for="current_password" class="block text-sm font-subheader text-y2k-violet mb-1">
                Current Password <span class="text-y2k-pink">*</span>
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
                New Password <span class="text-y2k-pink">*</span>
            </label>
            <input type="password" id="password" name="password" required
                   autocomplete="new-password"
                   minlength="8"
                   class="input-y2k @error('password') border-red-400 @enderror">
            @error('password')
                <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
            @enderror
            <p class="mt-1 text-xs text-y2k-violet/50 font-sans">Minimum 8 characters</p>
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-subheader text-y2k-violet mb-1">
                Confirm New Password <span class="text-y2k-pink">*</span>
            </label>
            <input type="password" id="password_confirmation" name="password_confirmation" required
                   autocomplete="new-password"
                   class="input-y2k">
        </div>

        <button type="submit" class="btn-gradient w-full py-3 text-sm">
            Change Password
        </button>
    </form>

    {{-- Danger Zone --}}
    <div class="mt-6 card-y2k animate-fade-in" style="animation-delay: 240ms">
        <h2 class="font-subheader text-red-600 text-base mb-3 border-b border-red-200/50 pb-3">Danger Zone</h2>
        <p class="font-sans text-y2k-violet/70 text-sm mb-4">
            Permanently delete your account and all associated data. This cannot be undone.
        </p>
        <a href="{{ route('profile.edit') }}#delete-account"
           class="inline-block px-5 py-2 font-subheader text-sm text-red-600 border border-red-400/50 rounded-y2k
                  hover:bg-red-50/50 transition">
            Delete Account
        </a>
    </div>

</div>
@endsection
