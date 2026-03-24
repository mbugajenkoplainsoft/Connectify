@extends('layouts.app')

@section('title','Connectify • Meet Your People')
@push('head')
    <meta name="description" content="Welcome to Connectify! Meet and connect with people who share your personality, interests, and values. Find real connections that go beyond the surface.">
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

    <h1 id="landing-title" class="text-6xl font-header text-y2k mb-4" style="position:relative;z-index:2">Connectify</h1>
    <p id="landing-subtitle" class="font-subheader text-y2k-pink text-xl" style="position:relative;z-index:2">Find Your People</p>
    <p id="landing-tagline" class="mt-2 font-sans text-y2k-violet/80 text-sm max-w-md mx-auto" style="position:relative;z-index:2">
        Connect with people who truly get you — by personality, interests, and values
    </p>

    <!-- Options + Panels -->
    <div class="mt-6 w-full max-w-md" style="position:relative;z-index:2" x-data="{ panel: null }">

        <!-- Buttons -->
        <div class="flex flex-row gap-3 justify-center">
            <button @click="panel = (panel === 'login' ? null : 'login')"
                    class="btn-gradient landing-btn py-2! px-4! rounded-y2k-xl font-subheader text-sm!">
                🔮 Log In
            </button>
            <button @click="panel = (panel === 'register' ? null : 'register')"
                    class="btn-gradient landing-btn py-2! px-4! rounded-y2k-xl font-subheader text-sm!">
                ✨ Create Account
            </button>
            <button @click="panel = (panel === 'about' ? null : 'about')"
                    class="btn-gradient landing-btn py-2! px-4! rounded-y2k-xl font-subheader text-sm!">
                💫 About
            </button>
        </div>

        <!-- Login Panel -->
        <div x-show="panel === 'login'" x-transition x-cloak class="mt-4 card-y2k landing-panel">
            <h2 class="text-xl font-header text-y2k mb-1 text-center">🔮 WELCOME BACK</h2>
            <p class="font-sans text-y2k-violet/80 text-sm text-center mb-4">Log in to keep connecting with your matches</p>
            <form method="POST" action="{{ route('login') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="login_email" class="block text-sm font-subheader text-y2k-violet-dark mb-1 font-semibold">Email</label>
                    <input id="login_email" class="input-y2k @error('email') border-red-400 @enderror"
                           type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" />
                    @error('email')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="login_password" class="block text-sm font-subheader text-y2k-violet-dark mb-1 font-semibold">Password</label>
                    <input id="login_password" class="input-y2k @error('password') border-red-400 @enderror"
                           type="password" name="password" required autocomplete="current-password" />
                    @error('password')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>
                <div class="flex items-center">
                    <input id="remember_me" type="checkbox" class="w-4 h-4 rounded border-y2k-violet/40 text-y2k focus:ring-y2k" name="remember">
                    <label for="remember_me" class="ms-2 text-sm font-sans text-y2k-violet/80">Remember me</label>
                </div>
                <div class="flex flex-col gap-3 pt-2">
                    <button type="submit" class="btn-gradient w-full py-3 rounded-y2k-xl font-subheader">Log In</button>
                    @if (Route::has('password.request'))
                        <a class="text-center text-sm text-y2k-pink hover:text-y2k font-subheader transition" href="{{ route('password.request') }}">
                            Forgot your password?
                        </a>
                    @endif
                </div>
                <div class="text-center border-t border-y2k-violet/20 pt-3">
                    <p class="text-sm text-y2k-violet/80 font-sans">
                        Don't have an account?
                        <button type="button" @click="panel = 'register'" class="text-y2k-pink hover:text-y2k font-subheader transition">Register here</button>
                    </p>
                </div>
            </form>
        </div>

        <!-- Register Panel -->
        <div x-show="panel === 'register'" x-transition x-cloak class="mt-4 card-y2k landing-panel">
            <h2 class="text-xl font-header text-y2k mb-1 text-center">✨ Create Your Account</h2>
            <p class="font-sans text-y2k-violet/80 text-sm text-center mb-4">Build your profile and start making real connections</p>
            <form method="POST" action="{{ route('register') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="reg_fname" class="block text-sm font-subheader text-y2k-violet-dark mb-1 font-semibold">First Name</label>
                    <input id="reg_fname" class="input-y2k @error('fname') border-red-400 @enderror"
                           type="text" name="fname" value="{{ old('fname') }}" required autocomplete="given-name" />
                    @error('fname')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="reg_lname" class="block text-sm font-subheader text-y2k-violet-dark mb-1 font-semibold">Last Name</label>
                    <input id="reg_lname" class="input-y2k @error('lname') border-red-400 @enderror"
                           type="text" name="lname" value="{{ old('lname') }}" required autocomplete="family-name" />
                    @error('lname')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="reg_email" class="block text-sm font-subheader text-y2k-violet-dark mb-1 font-semibold">Email</label>
                    <input id="reg_email" class="input-y2k @error('email') border-red-400 @enderror"
                           type="email" name="email" value="{{ old('email') }}" required autocomplete="username" />
                    @error('email')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="reg_password" class="block text-sm font-subheader text-y2k-violet-dark mb-1 font-semibold">Password</label>
                    <input id="reg_password" class="input-y2k @error('password') border-red-400 @enderror"
                           type="password" name="password" required autocomplete="new-password" />
                    @error('password')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="reg_password_confirmation" class="block text-sm font-subheader text-y2k-violet-dark mb-1 font-semibold">Confirm Password</label>
                    <input id="reg_password_confirmation" class="input-y2k @error('password_confirmation') border-red-400 @enderror"
                           type="password" name="password_confirmation" required autocomplete="new-password" />
                    @error('password_confirmation')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>
                <div class="flex flex-col gap-3 pt-2">
                    <button type="submit" class="btn-gradient w-full py-3 rounded-y2k-xl font-subheader">Create Account</button>
                </div>
                <div class="text-center border-t border-y2k-violet/20 pt-3">
                    <p class="text-sm text-y2k-violet/80 font-sans">
                        Already have an account?
                        <button type="button" @click="panel = 'login'" class="text-y2k-pink hover:text-y2k font-subheader transition">Log in here</button>
                    </p>
                </div>
            </form>
        </div>

        <!-- About Panel -->
        <div x-show="panel === 'about'" x-transition x-cloak class="mt-4 card-y2k landing-panel">
            <h2 class="text-xl font-header text-y2k mb-4 text-center">💫 About Connectify</h2>
            <div class="space-y-4">
                <div class="flex items-start gap-3">
                    <span class="text-2xl">✨</span>
                    <div>
                        <h3 class="font-subheader text-y2k mb-1">Express Yourself</h3>
                        <p class="font-sans text-y2k-violet/80 text-sm">Set your interests, personality type, and vibe — let people see the real you</p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="text-2xl">💌</span>
                    <div>
                        <h3 class="font-subheader text-y2k mb-1">Find Your People</h3>
                        <p class="font-sans text-y2k-violet/80 text-sm">Browse people who match your personality, values, and interests — plus optional astrology insights</p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="text-2xl">💬</span>
                    <div>
                        <h3 class="font-subheader text-y2k mb-1">Start Connecting</h3>
                        <p class="font-sans text-y2k-violet/80 text-sm">Send a match request and start a real conversation with the people you click with</p>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Footer -->
    <div id="landing-footer" class="mt-8 text-center text-xs text-y2k-violet font-sans" style="position:relative;z-index:2">
        <p>🔒 Private • Secure • Free</p>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/landing.js')
@endpush
