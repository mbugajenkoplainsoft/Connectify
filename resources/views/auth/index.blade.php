@extends('layouts.app')

@section('title','Connectify • Find Your Perfect Match')
@push('head')
    <meta name="description" content="Welcome to Connectify! Match and connect with people based on horoscope, MBTI, shared interests, and more. Create a profile and start meeting like-minded people today.">
@endpush

@section('content')

        <h1 class="text-6xl font-header text-y2k mb-4">✨ Connectify</h1>
        <p class="font-subheader text-y2k-pink text-xl">Find Your People</p>
        <p class="mt-2 font-sans text-y2k-violet/80 text-sm max-w-md mx-auto">
            Match with others based on horoscope, MBTI, shared interests, and more
        </p>


    <!-- Auth Options Card -->
    <div class="mt-4 card-y2k animate-fade-in">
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
                   class="btn-gradient py-3 rounded-y2k-xl w-full font-subheader">
                    ✨ Create Account
                </a>
            </div>
        </div>
    </div>

    <br/>



    <!-- Features Section -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-10 max-w-4xl w-full animate-fade-in" style="animation-delay: 200ms">

        
        <div class="card-y2k text-center">
            <div class="text-3xl mb-3">💫</div>
            <h3 class="font-subheader text-y2k mb-2">Birth Chart</h3>
            <p class="font-sans text-y2k-violet/80 text-sm">View your birth chart and astrological profile</p>
        </div>

        <div class="card-y2k text-center">
            <div class="text-3xl mb-3">💫</div>
            <h3 class="font-subheader text-y2k mb-2">Profile</h3>
            <p class="font-sans text-y2k-violet/80 text-sm">Set your interests, MBTI, and match preferences</p>
        </div>

        <div class="card-y2k text-center">
            <div class="text-3xl mb-3">🔮</div>
            <h3 class="font-subheader text-y2k mb-2">Connect</h3>
            <p class="font-sans text-y2k-violet/80 text-sm">Browse and match with like-minded people</p>
        </div>
    </div>

    <!-- Footer -->
    <div class="mt-8 text-center text-xs text-y2k-violet font-sans animate-fade-in" style="animation-delay: 200ms">
        <p>🔒 Private • Secure • Free</p>
    </div>
@endsection
