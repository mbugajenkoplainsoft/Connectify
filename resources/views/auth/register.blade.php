@extends('layouts.app')

@section('title', 'Register • '.config('app.name'))
@push('head')
    <meta name="description" content="Create your Connectify account and start connecting with people based on personality, interests, and values.">
@endpush

@section('content')
    <div class="mb-8 text-center animate-fade-in">
        <h1 class="text-3xl font-header text-y2k mb-2">✨ Create Your Account</h1>
        <p class="font-sans text-y2k-violet/80 text-sm">Build your profile and start making real connections</p>
    </div>

    <div class="card-y2k w-full max-w-md animate-fade-in" style="animation-delay: 100ms">

        <form method="POST" action="{{ route('register') }}" class="space-y-6">
            @csrf

            <!-- First Name -->
            <div>
                <label for="fname" class="block text-sm font-subheader text-y2k-violet-dark mb-2 font-semibold">
                    {{ __('First Name') }}
                </label>
                <input id="fname" class="input-y2k @error('fname') border-red-400 @enderror"
                       type="text" name="fname" value="{{ old('fname') }}" required autofocus autocomplete="given-name" />
                @error('fname')
                    <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                @enderror
            </div>

            <!-- Last Name -->
            <div>
                <label for="lname" class="block text-sm font-subheader text-y2k-violet-dark mb-2 font-semibold">
                    {{ __('Last Name') }}
                </label>
                <input id="lname" class="input-y2k @error('lname') border-red-400 @enderror"
                       type="text" name="lname" value="{{ old('lname') }}" required autocomplete="family-name" />
                @error('lname')
                    <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                @enderror
            </div>

            <!-- Email Address -->
            <div>
                <label for="email" class="block text-sm font-subheader text-y2k-violet-dark mb-2 font-semibold">
                    {{ __('Email') }}
                </label>
                <input id="email" class="input-y2k @error('email') border-red-400 @enderror"
                       type="email" name="email" value="{{ old('email') }}" required autocomplete="username" />
                @error('email')
                    <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                @enderror
            </div>

            <!-- Password -->
            <div>
                <label for="password" class="block text-sm font-subheader text-y2k-violet-dark mb-2 font-semibold">
                    {{ __('Password') }}
                </label>
                <input id="password" class="input-y2k @error('password') border-red-400 @enderror"
                       type="password" name="password" required autocomplete="new-password" />
                @error('password')
                    <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                @enderror
            </div>

            <!-- Confirm Password -->
            <div>
                <label for="password_confirmation" class="block text-sm font-subheader text-y2k-violet-dark mb-2 font-semibold">
                    {{ __('Confirm Password') }}
                </label>
                <input id="password_confirmation" class="input-y2k @error('password_confirmation') border-red-400 @enderror"
                       type="password" name="password_confirmation" required autocomplete="new-password" />
                @error('password_confirmation')
                    <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                @enderror
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-col gap-3 pt-4">
                <button type="submit" class="btn-gradient w-full py-3 rounded-y2k-xl font-subheader">
                    {{ __('Create Account') }}
                </button>
            </div>

            <!-- Login Link -->
            <div class="text-center border-t border-y2k-violet/20 pt-4">
                <p class="text-sm text-y2k-violet/80 font-sans">
                    {{ __('Already have an account?') }}
                    <a href="{{ route('login') }}" class="text-y2k-pink hover:text-y2k font-subheader transition">
                        {{ __('Log in here') }}
                    </a>
                </p>
            </div>
        </form>
    </div>

    <div class="mt-8 text-center text-xs text-y2k-violet/40 font-sans animate-fade-in" style="animation-delay: 200ms">
        <p>🔒 Your data is secure and encrypted</p>
    </div>
@endsection
