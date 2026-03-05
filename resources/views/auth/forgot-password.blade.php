@extends('layouts.app')

@section('title', 'Reset Password • '.config('app.name'))
@push('head')
    <meta name="description" content="Forgot your password? Enter your email to receive a password reset link.">
@endpush

@section('content')
    <div class="mb-8 text-center animate-fade-in">
        <h1 class="text-3xl font-header text-y2k mb-2">🔑 Reset Password</h1>
        <p class="font-sans text-y2k-violet/80 text-sm">Enter your email to receive a reset link</p>
    </div>

    <div class="card-y2k w-full max-w-md animate-fade-in" style="animation-delay: 100ms">

        <!-- Session Status -->
        @if (session('status'))
            <div class="mb-4 p-4 bg-emerald-300/20 rounded-y2k border border-emerald-300/40">
                <p class="text-sm text-emerald-700 font-subheader">{{ session('status') }}</p>
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="space-y-6">
            @csrf

            <!-- Email Address -->
            <div>
                <label for="email" class="block text-sm font-subheader text-y2k-violet-dark mb-2 font-semibold">
                    {{ __('Email') }}
                </label>
                <input id="email" class="input-y2k @error('email') border-red-400 @enderror" 
                       type="email" name="email" :value="old('email')" required autofocus />
                @error('email')
                    <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                @enderror
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-col gap-3 pt-4">
                <button type="submit" class="btn-gradient w-full py-3 rounded-y2k-xl font-subheader">
                    {{ __('Send Reset Link') }}
                </button>

                <a class="text-center text-sm text-y2k-pink hover:text-y2k font-subheader transition" href="{{ route('login') }}">
                    {{ __('Back to login') }}
                </a>
            </div>
        </form>
    </div>

    <div class="mt-8 text-center text-xs text-y2k-violet/40 font-sans animate-fade-in" style="animation-delay: 200ms">
        <p>🔒 Your data is secure and encrypted</p>
    </div>
@endsection
