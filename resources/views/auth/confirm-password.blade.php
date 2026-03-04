@extends('layouts.app')

@section('title', 'Confirm Password • '.config('app.name'))

@section('content')
    <div class="guest-layout-header">
        <h1 class="text-3xl font-header text-y2k mb-2">🔑 Confirm Password</h1>
        <p class="font-sans text-y2k-violet/80 text-sm">Please confirm your password to continue</p>
    </div>

    <div class="card-y2k guest-layout-card">

        <form method="POST" action="{{ route('password.confirm') }}" class="space-y-6">
            @csrf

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

            <!-- Action Buttons -->
            <div class="flex flex-col gap-3 pt-4">
                <button type="submit" class="btn-gradient w-full py-3 rounded-y2k-xl font-subheader">
                    {{ __('Confirm') }}
                </button>

                <a class="text-center text-sm text-y2k-pink hover:text-y2k font-subheader transition" href="{{ route('login') }}">
                    {{ __('Back to login') }}
                </a>
            </div>
        </form>
    </div>

    <div class="guest-layout-footer">
        <p>🔒 Your data is secure and encrypted</p>
    </div>
@endsection
