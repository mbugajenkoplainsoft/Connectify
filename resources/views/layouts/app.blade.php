@php
    $currentSettings = auth()->check() ? auth()->user()->settings : null;
    $themeClasses = collect([
        $currentSettings?->dark_mode ? 'theme-dark' : null,
        $currentSettings?->high_contrast ? 'theme-high-contrast' : null,
        $currentSettings?->reduce_motion ? 'motion-reduce' : null,
        'font-scale-' . ($currentSettings?->font_size ?? 'md'),
    ])->filter()->implode(' ');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="{{ $themeClasses }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', config('app.name', 'Connectify'))</title>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        {{-- page-specific head additions (meta tags, styles, scripts) --}}
        @stack('head')
    </head>
    <body class="font-sans antialiased bg-y2k-gradient {{ $themeClasses }} @yield('body-classes')"
          data-font-size="{{ $currentSettings?->font_size ?? 'md' }}"
          data-profile-visibility="{{ $currentSettings?->profile_visibility ?? 'public' }}">
        {{-- animated background always available --}}
        <canvas id="animated-bg"></canvas>

        {{-- wrapper: pages can override via @section('wrapper-classes', '...') --}}
        <div class="w-full @yield('wrapper-classes', 'flex flex-col items-center justify-center min-h-screen px-4 py-12 relative z-10')">
            @yield('content')
        </div>

        @stack('scripts')
    </body>
</html>
