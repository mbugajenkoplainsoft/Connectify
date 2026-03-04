<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', config('app.name', 'Connectify'))</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        {{-- page-specific head additions (meta tags, styles, scripts) --}}
        @stack('head')
    </head>
    <body class="font-sans antialiased bg-y2k-gradient @yield('body-classes')">
        {{-- animated background always available --}}
        <canvas id="animated-bg"></canvas>

        {{-- wrapper may supply extra layout classes (padding, positioning, etc.) --}}
        <div class="@yield('wrapper-classes','guest-layout')">
            @yield('content')
        </div>

        @stack('scripts')
    </body>
</html>

