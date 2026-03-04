<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Connectify') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="relative min-h-screen bg-gradient-to-br from-y2k-pastel via-y2k-blue-pastel to-y2k-pink-pastel">
        <div class="min-h-screen flex flex-col justify-center items-center py-12 px-4 relative z-10">
            <!-- Logo/Branding -->
            <div class="mb-8 text-center animate-fade-in">
                <h1 class="text-5xl font-header text-y2k drop-shadow-lg">✨ Connectify</h1>
                <p class="mt-2 font-subheader text-y2k-pink text-sm">Your Cosmic Connection Platform</p>
            </div>

            <!-- Auth Card -->
            <div class="w-full max-w-md card-y2k animate-fade-in" style="animation-delay: 100ms">
                {{ $slot }}
            </div>

            <!-- Footer -->
            <div class="mt-8 text-center text-xs text-y2k-violet/70 font-sans animate-fade-in" style="animation-delay: 200ms">
                <p>🔒 Your data is secure and encrypted</p>
            </div>
        </div>
    </body>
</html>
