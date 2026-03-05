@extends('layouts.app')

@section('title', 'Reset Password • '.config('app.name'))

@section('content')
    <div class="mb-8 text-center animate-fade-in">
        <h1 class="text-3xl font-header text-y2k mb-2">🔐 Set New Password</h1>
        <p class="font-sans text-y2k-violet/80 text-sm">Create a strong password for your Connectify account</p>
    </div>

    <div class="card-y2k w-full max-w-md animate-fade-in" style="animation-delay: 100ms">

        <form method="POST" action="{{ route('password.store') }}" class="space-y-6">
            @csrf

            <!-- Password Reset Token -->
            <input type="hidden" name="token" value="{{ $request->route('token') }}">

            <!-- Email Address -->
            <div>
                <label for="email" class="block text-sm font-subheader text-y2k-violet-dark mb-2 font-semibold">
                    {{ __('Email') }}
                </label>
                <input id="email" class="input-y2k @error('email') border-red-400 @enderror" 
                       type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="username" />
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
                    {{ __('Reset Password') }}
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
