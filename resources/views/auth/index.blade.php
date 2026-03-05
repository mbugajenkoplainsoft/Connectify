@extends('layouts.app')

@section('title','Connectify • Your Cosmic Connection Platform')
@push('head')
    <meta name="description" content="Welcome to Connectify! Log in or create an account to explore your cosmic journey. Discover your birth chart, manage your profile, and connect with like-minded individuals.">
@endpush

@section('content')
    <div class="mb-8 text-center animate-fade-in">
        <h1 class="text-6xl font-header text-y2k mb-4">✨ Connectify</h1>
        <p class="font-subheader text-y2k-pink text-xl">Discover Your Cosmic Connection</p>
        <p class="mt-2 font-sans text-y2k-violet/80 text-sm max-w-md mx-auto">
            Explore astrology, find your cosmic blueprint, and connect with like-minded souls
        </p>
    </div>

    <!-- Auth Options Card -->
    <div class="card-y2k w-full max-w-md animate-fade-in" style="animation-delay: 100ms">
        <div class="space-y-4 text-center">
            <p class="font-sans text-y2k-violet/80">
                Your personalized journey awaits
            </p>

            <div class="flex flex-col gap-3">
                <a href="{{ route('login') }}"
                   class="btn-gradient py-3 rounded-y2k-xl w-full font-subheader">
                    🔮 Log In
                </a>
                <a href="{{ route('register') }}"
                   class="px-6 py-3 bg-y2k-blue/20 text-y2k hover:bg-y2k-blue/40 font-subheader rounded-y2k-xl border border-y2k-violet/30 transition w-full">
                    ✨ Create Account
                </a>
            </div>
        </div>
    </div>

    <!-- Features Section -->
    <div class="mt-16 grid grid-cols-1 sm:grid-cols-3 gap-10 max-w-4xl w-full animate-fade-in" style="animation-delay: 200ms">
        <div class="card-y2k text-center">
            <div class="text-3xl mb-3">🌟</div>
            <h3 class="font-subheader text-y2k mb-2">Birth Chart</h3>
            <p class="font-sans text-y2k-violet/80 text-sm">View your natal chart and cosmic blueprint</p>
        </div>

        <div class="card-y2k text-center">
            <div class="text-3xl mb-3">💫</div>
            <h3 class="font-subheader text-y2k mb-2">Profile</h3>
            <p class="font-sans text-y2k-violet/80 text-sm">Customize your astrological preferences</p>
        </div>

        <div class="card-y2k text-center">
            <div class="text-3xl mb-3">🔮</div>
            <h3 class="font-subheader text-y2k mb-2">Connect</h3>
            <p class="font-sans text-y2k-violet/80 text-sm">Find your cosmic connections</p>
        </div>
    </div>

    <!-- Footer -->
    <div class="mt-8 text-center text-xs text-y2k-violet/40 font-sans animate-fade-in" style="animation-delay: 300ms">
        <p>🔒 Private • Secure • Cosmic</p>
    </div>
@endsection
