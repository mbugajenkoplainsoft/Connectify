@extends('layouts.app')

@section('title', 'Log In • '.config('app.name'))
@push('head')
    <meta name="description" content="Log in to Connectify and explore your cosmic journey. Access your birth chart, manage your profile, and connect with like-minded individuals.">
@endpush

@section('content')
    <div class="mb-8 text-center animate-fade-in">
        <h1 class="text-3xl font-header text-y2k mb-2">🔮 WELCOME BACK</h1>
        <p class="font-sans text-y2k-violet/80 text-sm">Log in to explore your cosmic journey</p>
    </div>

    <div class="card-y2k w-full max-w-md animate-fade-in" style="animation-delay: 100ms">

        <form method="POST" action="{{ route('login') }}" class="space-y-6">
            @csrf

            <!-- Email Address -->
            <div>
                <label for="email" class="block text-sm font-subheader text-y2k-violet-dark mb-2 font-semibold">
                    {{ __('Email') }}
                </label>
                <input id="email" class="input-y2k @error('email') border-red-400 @enderror"
                       type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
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
                       type="password" name="password" required autocomplete="current-password" />
                @error('password')
                    <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                @enderror
            </div>

            <!-- Remember Me -->
            <div class="flex items-center">
                <input id="remember_me" type="checkbox" class="w-4 h-4 rounded border-y2k-violet/40 text-y2k focus:ring-y2k" name="remember">
                <label for="remember_me" class="ms-2 text-sm font-sans text-y2k-violet/80">
                    {{ __('Remember me') }}
                </label>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-col gap-3 pt-4">
                <button type="submit" class="btn-gradient w-full py-3 rounded-y2k-xl font-subheader">
                    {{ __('Log In') }}
                </button>

                @if (Route::has('password.request'))
                    <a class="text-center text-sm text-y2k-pink hover:text-y2k font-subheader transition" href="{{ route('password.request') }}">
                        {{ __('Forgot your password?') }}
                    </a>
                @endif
            </div>

            <!-- Register Link -->
            <div class="text-center border-t border-y2k-violet/20 pt-4">
                <p class="text-sm text-y2k-violet/80 font-sans">
                    {{ __("Don't have an account?") }}
                    <a href="{{ route('register') }}" class="text-y2k-pink hover:text-y2k font-subheader transition">
                        {{ __('Register here') }}
                    </a>
                </p>
            </div>
        </form>
    </div>

    <div class="mt-8 text-center text-xs text-y2k-violet/40 font-sans animate-fade-in" style="animation-delay: 200ms">
        <p>🔒 Your data is secure and encrypted</p>
    </div>
@endsection
