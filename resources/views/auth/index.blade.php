@extends('layouts.app')

@section('hide-global-legal-footer', '1')

@section('title','Connectify • Meet Your People')
@push('head')
    <meta name="description" content="{{ __('ui.auth.meta_description') }}">
    <style>
        /* Positions for decorative floating stars */
        #deco-1  { top: 7%;  left: 6%;  font-size: 2rem;  }
        #deco-2  { top: 14%; right: 7%; font-size: 1.6rem; animation-delay: -0.8s !important; }
        #deco-3  { top: 4%;  left: 46%; font-size: 1.4rem; animation-delay: -1.7s !important; }
        #deco-4  { top: 70%; left: 5%;  font-size: 1.8rem; animation-delay: -0.3s !important; }
        #deco-5  { top: 62%; right: 6%; font-size: 1.5rem; animation-delay: -2.2s !important; }
        #deco-6  { top: 83%; right: 20%;font-size: 1.3rem; animation-delay: -1.0s !important; }
        #deco-7  { top: 88%; left: 18%; font-size: 1.2rem; animation-delay: -1.5s !important; }
        #deco-8  { top: 38%; left: 3%;  font-size: 1.1rem; animation-delay: -2.8s !important; }
        #deco-9  { top: 45%; right: 4%; font-size: 1.2rem; animation-delay: -0.5s !important; }
    </style>
@endpush

@section('content')
    @php
        $schoolName = config('legal.school_name');
        $projectNotice = filled($schoolName)
            ? __('ui.auth.project_notice_with_school', ['school' => $schoolName])
            : __('ui.auth.project_notice');
        $oldPanel = old('auth_panel');
        $requestedPanel = request()->query('panel');
        $hasRegisterInput = old('fname') !== null || old('lname') !== null;
        $hasRegisterErrors = $errors->hasAny(['fname', 'lname', 'password_confirmation']) || ($hasRegisterInput && $errors->any());
        $hasLoginErrors = ! $hasRegisterInput && $errors->hasAny(['email', 'password']);

        $initialPanel = in_array($oldPanel, ['login', 'register', 'about'], true)
            ? $oldPanel
            : (in_array($requestedPanel, ['login', 'register', 'about'], true)
                ? $requestedPanel
                : ($hasRegisterErrors ? 'register' : ($hasLoginErrors ? 'login' : null)));
    @endphp

    {{-- Floating decorative stars (positioned fixed so they span the viewport) --}}
    <div class="fixed inset-0 overflow-hidden pointer-events-none" style="z-index:1" aria-hidden="true">
        <span id="deco-1" class="deco-star absolute">✨</span>
        <span id="deco-2" class="deco-star absolute">💫</span>
        <span id="deco-3" class="deco-star absolute">⭐</span>
        <span id="deco-4" class="deco-star absolute">🔮</span>
        <span id="deco-5" class="deco-star absolute">⚡</span>
        <span id="deco-6" class="deco-star absolute">🌙</span>
        <span id="deco-7" class="deco-star absolute">💜</span>
        <span id="deco-8" class="deco-star absolute">🌟</span>
        <span id="deco-9" class="deco-star absolute">✦</span>
    </div>

    <p class="inline-flex items-center gap-2 rounded-full border border-y2k-pink/40 bg-white/15 px-4 py-2 text-xs font-subheader uppercase tracking-[0.25em] text-y2k-pink shadow-[0_0_24px_rgba(255,255,255,0.12)]"
       style="position:relative;z-index:2">
        {{ __('ui.auth.project_badge') }}
    </p>
    <h1 id="landing-title" class="text-6xl font-header text-y2k mb-4" style="position:relative;z-index:2">{{ __('ui.common.app_name') }}</h1>
    <p id="landing-subtitle" class="font-subheader text-y2k-pink text-xl" style="position:relative;z-index:2">{{ __('ui.auth.tagline') }}</p>
    <p id="landing-tagline" class="mt-2 font-sans text-y2k-violet/80 text-sm max-w-md mx-auto" style="position:relative;z-index:2">
        {{ __('ui.auth.subtitle') }}
    </p>
    <p class="mt-4 max-w-xl rounded-y2k-xl border border-white/25 bg-white/12 px-4 py-3 text-sm font-sans text-y2k-violet/85"
       style="position:relative;z-index:2">
        {{ $projectNotice }}
    </p>

    <!-- Options + Panels -->
    <div class="mt-6 w-full max-w-md" style="position:relative;z-index:2" x-data="{ panel: @js($initialPanel) }">

        <!-- Buttons -->
        <div class="flex flex-row gap-3 justify-center">
            <button @click="panel = (panel === 'login' ? null : 'login')"
                    class="btn-gradient landing-btn py-2! px-4! rounded-y2k-xl font-subheader text-sm!">
                {{ __('ui.auth.btn_login') }}
            </button>
            <button @click="panel = (panel === 'register' ? null : 'register')"
                    class="btn-gradient landing-btn py-2! px-4! rounded-y2k-xl font-subheader text-sm!">
                {{ __('ui.auth.btn_register') }}
            </button>
            <button @click="panel = (panel === 'about' ? null : 'about')"
                    class="btn-gradient landing-btn py-2! px-4! rounded-y2k-xl font-subheader text-sm!">
                {{ __('ui.auth.btn_about') }}
            </button>
        </div>

        <!-- Login Panel -->
        <div x-show="panel === 'login'" x-transition x-cloak class="mt-4 card-y2k landing-panel">
            <h2 class="text-xl font-header text-y2k mb-1 text-center">{{ __('ui.auth.login_title') }}</h2>
            <p class="font-sans text-y2k-violet/80 text-sm text-center mb-4">{{ __('ui.auth.login_subtitle') }}</p>
            <form method="POST" action="{{ route('login') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="auth_panel" value="login" />
                <div>
                    <label for="login_email" class="block text-sm font-subheader text-y2k-violet-dark mb-1 font-semibold">{{ __('ui.auth.email') }}</label>
                    <input id="login_email" class="input-y2k @error('email') border-red-400 @enderror"
                           type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" />
                    @error('email')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="login_password" class="block text-sm font-subheader text-y2k-violet-dark mb-1 font-semibold">{{ __('ui.auth.password') }}</label>
                    <input id="login_password" class="input-y2k @error('password') border-red-400 @enderror"
                           type="password" name="password" required autocomplete="current-password" />
                    @error('password')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>
                <div class="flex items-center">
                    <input id="remember_me" type="checkbox" class="w-4 h-4 rounded border-y2k-violet/40 text-y2k focus:ring-y2k" name="remember">
                    <label for="remember_me" class="ms-2 text-sm font-sans text-y2k-violet/80">{{ __('ui.auth.remember_me') }}</label>
                </div>
                <div class="flex flex-col gap-3 pt-2">
                    <button type="submit" class="btn-gradient w-full py-3 rounded-y2k-xl font-subheader">{{ __('ui.auth.btn_submit_login') }}</button>
                    @if (Route::has('password.request'))
                        <a class="text-center text-sm text-y2k-pink hover:text-y2k font-subheader transition" href="{{ route('password.request') }}">
                            {{ __('ui.auth.forgot_password') }}
                        </a>
                    @endif
                </div>
                <div class="text-center border-t border-y2k-violet/20 pt-3">
                    <p class="text-sm text-y2k-violet/80 font-sans">
                        {{ __('ui.auth.no_account') }}
                        <button type="button" @click="panel = 'register'" class="text-y2k-pink hover:text-y2k font-subheader transition">{{ __('ui.auth.register_here') }}</button>
                    </p>
                </div>
            </form>
        </div>

        <!-- Register Panel -->
        <div x-show="panel === 'register'" x-transition x-cloak class="mt-4 card-y2k landing-panel">
            <h2 class="text-xl font-header text-y2k mb-1 text-center">{{ __('ui.auth.register_title') }}</h2>
            <p class="font-sans text-y2k-violet/80 text-sm text-center mb-4">{{ __('ui.auth.register_subtitle') }}</p>
            <form method="POST" action="{{ route('register') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="auth_panel" value="register" />
                <div>
                    <label for="reg_fname" class="block text-sm font-subheader text-y2k-violet-dark mb-1 font-semibold">{{ __('ui.auth.first_name') }}</label>
                    <input id="reg_fname" class="input-y2k @error('fname') border-red-400 @enderror"
                           type="text" name="fname" value="{{ old('fname') }}" required autocomplete="given-name" />
                    @error('fname')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="reg_lname" class="block text-sm font-subheader text-y2k-violet-dark mb-1 font-semibold">{{ __('ui.auth.last_name') }}</label>
                    <input id="reg_lname" class="input-y2k @error('lname') border-red-400 @enderror"
                           type="text" name="lname" value="{{ old('lname') }}" required autocomplete="family-name" />
                    @error('lname')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="reg_email" class="block text-sm font-subheader text-y2k-violet-dark mb-1 font-semibold">{{ __('ui.auth.email') }}</label>
                    <input id="reg_email" class="input-y2k @error('email') border-red-400 @enderror"
                           type="email" name="email" value="{{ old('email') }}" required autocomplete="username" />
                    @error('email')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="reg_password" class="block text-sm font-subheader text-y2k-violet-dark mb-1 font-semibold">{{ __('ui.auth.password') }}</label>
                    <input id="reg_password" class="input-y2k @error('password') border-red-400 @enderror"
                           type="password" name="password" required autocomplete="new-password" />
                    @error('password')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="reg_password_confirmation" class="block text-sm font-subheader text-y2k-violet-dark mb-1 font-semibold">{{ __('ui.auth.password_confirm') }}</label>
                    <input id="reg_password_confirmation" class="input-y2k @error('password_confirmation') border-red-400 @enderror"
                           type="password" name="password_confirmation" required autocomplete="new-password" />
                    @error('password_confirmation')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>
                <div class="flex flex-col gap-3 pt-2">
                    <button type="submit" class="btn-gradient w-full py-3 rounded-y2k-xl font-subheader">{{ __('ui.auth.btn_submit_register') }}</button>
                </div>
                <div class="text-center border-t border-y2k-violet/20 pt-3">
                    <p class="text-sm text-y2k-violet/80 font-sans">
                        {{ __('ui.auth.have_account') }}
                        <button type="button" @click="panel = 'login'" class="text-y2k-pink hover:text-y2k font-subheader transition">{{ __('ui.auth.login_here') }}</button>
                    </p>
                </div>
            </form>
        </div>

        <!-- About Panel -->
        <div x-show="panel === 'about'" x-transition x-cloak class="mt-4 card-y2k landing-panel">
            <h2 class="text-xl font-header text-y2k mb-4 text-center">{{ __('ui.auth.about_title') }}</h2>
            <div class="space-y-4">
                <div class="flex items-start gap-3">
                    <span class="text-2xl">✨</span>
                    <div>
                        <h3 class="font-subheader text-y2k mb-1">{{ __('ui.auth.about_1_title') }}</h3>
                        <p class="font-sans text-y2k-violet/80 text-sm">{{ __('ui.auth.about_1_text') }}</p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="text-2xl">💌</span>
                    <div>
                        <h3 class="font-subheader text-y2k mb-1">{{ __('ui.auth.about_2_title') }}</h3>
                        <p class="font-sans text-y2k-violet/80 text-sm">{{ __('ui.auth.about_2_text') }}</p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="text-2xl">💬</span>
                    <div>
                        <h3 class="font-subheader text-y2k mb-1">{{ __('ui.auth.about_3_title') }}</h3>
                        <p class="font-sans text-y2k-violet/80 text-sm">{{ __('ui.auth.about_3_text') }}</p>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Footer -->
    <div id="landing-footer" class="mt-8 text-center text-xs text-y2k-violet font-sans" style="position:relative;z-index:2">
        <p>{{ __('ui.auth.footer') }}</p>
        <div class="mt-3">
            @include('partials.legal-links')
        </div>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/landing.js')
@endpush
