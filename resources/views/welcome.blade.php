<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connectify • Your Connection Platform</title>
    <!-- Styles -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative min-h-screen">
    <div class="fixed inset-0 -z-10 bg-linear-to-br from-y2k-pastel via-y2k-blue-pastel to-y2k-pink-pastel"></div>
    
    <div class="relative min-h-screen flex flex-col items-center justify-center px-4 py-12">
        <!-- Header -->
        <div class="text-center mb-12 animate-fade-in">
            <h1 class="text-6xl font-header text-y2k drop-shadow-lg mb-4">✨ Connectify</h1>
            {{-- <p class="font-subheader text-y2k-pink text-xl">Discover Your Cosmic Connection</p>
            <p class="mt-2 font-sans text-y2k-violet/80 text-sm max-w-md mx-auto">
                Explore astrology, find your cosmic blueprint, and connect with like-minded souls
            </p> --}}
        </div>

        <!-- Main Card -->
        <div class="card-y2k max-w-md w-full text-center animate-fade-in" style="animation-delay: 100ms">
            <div class="space-y-4">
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
        <div class="mt-16 grid grid-cols-1 sm:grid-cols-3 gap-6 max-w-4xl w-full animate-fade-in" style="animation-delay: 200ms">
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
        <div class="mt-16 text-center text-xs text-y2k-violet/70 font-sans">
            <p>🔒 Private • Secure • Cosmic</p>
        </div>
    </div>
</body>
</html>
