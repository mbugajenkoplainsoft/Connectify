@extends('layouts.app')

@section('title', 'Verify Email • '.config('app.name'))

@section('content')
    <div class="mb-8 text-center animate-fade-in">
        <h1 class="text-3xl font-header text-y2k mb-2">✉️ Check Your Inbox!</h1>
        <p class="font-sans text-y2k-violet/80 text-sm">One more step before you start connecting</p>
    </div>

    <div class="card-y2k w-full max-w-md animate-fade-in" style="animation-delay: 100ms">

        <!-- Verification Message -->
        <div class="p-4 bg-y2k-blue/20 rounded-y2k border border-y2k-blue/40 mb-6">
            <p class="text-sm text-y2k-violet/90 font-sans">
                {{ __("Thanks for signing up! We've sent a verification link to your email address. Please check your inbox and click the link to verify your account.") }}
            </p>
        </div>

        <!-- Verification Link Sent Message -->
        @if (session('status') == 'verification-link-sent')
            <div class="mb-6 p-4 bg-emerald-300/20 rounded-y2k border border-emerald-300/40">
                <p class="text-sm text-emerald-700 font-subheader">
                    {{ __('A new verification link has been sent to the email address you provided during registration.') }}
                </p>
            </div>
        @endif

        <!-- Action Buttons -->
        <div class="space-y-4 pt-4">

            {{-- Continue button (shown while mail service isn't active — email is auto-verified) --}}
            @auth
                @if(auth()->user()->hasVerifiedEmail())
                    <a href="{{ route('hub') }}" class="btn-gradient block w-full py-3 rounded-y2k-xl font-subheader text-center">
                        {{ __('Continue to Setup') }}
                    </a>
                @endif
            @endauth

            <form method="POST" action="{{ route('verification.send') }}" class="w-full">
                @csrf
                <button type="submit" class="w-full px-4 py-3 border border-y2k-violet/30 rounded-y2k-xl text-y2k-violet/70 hover:text-y2k-violet font-subheader transition text-sm">
                    {{ __('Resend Verification Email') }}
                </button>
            </form>

            <form method="POST" action="{{ route('logout') }}" class="w-full">
                @csrf
                <button type="submit" class="w-full px-4 py-3 text-y2k-pink hover:text-y2k font-subheader transition text-sm">
                    {{ __('Log Out') }}
                </button>
            </form>
        </div>
    </div>

    <div class="mt-8 text-center text-xs text-y2k-violet/40 font-sans animate-fade-in" style="animation-delay: 200ms">
        <p>🔒 Your data is secure and encrypted</p>
    </div>
@endsection
