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

        {{-- Language switcher — top-right corner, always visible --}}
        @php $currentLocale = app()->getLocale(); @endphp
        <div class="fixed top-3 right-3 z-50 flex items-center gap-1" aria-label="{{ __('ui.lang.switch_label') }}">
            <form method="POST" action="{{ route('language.switch', 'en') }}">
                @csrf
                <button type="submit"
                        class="px-2 py-1 text-xs font-subheader rounded transition-all border
                               {{ $currentLocale === 'en'
                                    ? 'bg-y2k-pink/80 border-y2k-pink text-white shadow-sm'
                                    : 'bg-white/20 border-white/30 text-y2k-violet/70 hover:bg-white/40' }}"
                        aria-label="{{ __('ui.lang.english') }}"
                        {{ $currentLocale === 'en' ? 'aria-current=true' : '' }}>
                    {{ __('ui.lang.en') }}
                </button>
            </form>
            <form method="POST" action="{{ route('language.switch', 'de') }}">
                @csrf
                <button type="submit"
                        class="px-2 py-1 text-xs font-subheader rounded transition-all border
                               {{ $currentLocale === 'de'
                                    ? 'bg-y2k-pink/80 border-y2k-pink text-white shadow-sm'
                                    : 'bg-white/20 border-white/30 text-y2k-violet/70 hover:bg-white/40' }}"
                        aria-label="{{ __('ui.lang.german') }}"
                        {{ $currentLocale === 'de' ? 'aria-current=true' : '' }}>
                    {{ __('ui.lang.de') }}
                </button>
            </form>
        </div>

        {{-- wrapper: pages can override via @section('wrapper-classes', '...') --}}
        <div class="w-full @yield('wrapper-classes', 'flex flex-col items-center justify-center min-h-screen px-4 py-12 relative z-10')">
            @yield('content')
        </div>

        @hasSection('hide-global-legal-footer')
        @else
            @php
                $legalFooterClasses = trim($__env->yieldContent('legal-footer-classes')) ?: 'relative z-10 px-4 pb-6';
            @endphp
            <footer class="{{ $legalFooterClasses }}">
                @include('partials.legal-links')
            </footer>
        @endif

        @stack('scripts')
    </body>
</html>
