@extends('layouts.app')

@section('title','Connectify • Find Your Perfect Match')
@push('head')
    <meta name="description" content="Welcome to Connectify! Match and connect with people based on horoscope, MBTI, shared interests, and more. Create a profile and start meeting like-minded people today.">
@endpush

@section('content')

    <h1 class="text-6xl font-header text-y2k mb-4">Connectify</h1>
    <p class="font-subheader text-y2k-pink text-xl">Find Your People</p>
    <p class="mt-2 font-sans text-y2k-violet/80 text-sm max-w-md mx-auto">
        Match with others based on horoscope, MBTI, shared interests, and more
    </p>

    <!-- Options + Panels -->
    <div class="mt-6 w-full max-w-md animate-fade-in" x-data="{ panel: null }">

        <!-- Buttons -->
        <div class="flex flex-row gap-3 justify-center">
            <button @click="panel = (panel === 'login' ? null : 'login')"
                    class="btn-gradient !py-2 !px-4 rounded-y2k-xl font-subheader !text-sm">
                🔮 Log In
            </button>
            <button @click="panel = (panel === 'register' ? null : 'register')"
                    class="btn-gradient !py-2 !px-4 rounded-y2k-xl font-subheader !text-sm">
                ✨ Create Account
            </button>
            <button @click="panel = (panel === 'about' ? null : 'about')"
                    class="btn-gradient !py-2 !px-4 rounded-y2k-xl font-subheader !text-sm">
                💫 About
            </button>
        </div>

        <!-- Login Panel -->
        <div x-show="panel === 'login'" x-transition x-cloak class="mt-4 card-y2k">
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
        <div x-show="panel === 'register'" x-transition x-cloak class="mt-4 card-y2k">
            <h2 class="text-xl font-header text-y2k mb-1 text-center">✨ Create Your Account</h2>
            <p class="font-sans text-y2k-violet/80 text-sm text-center mb-4">Set up your profile and start finding your matches</p>
            <form method="POST" action="{{ route('register') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="reg_name" class="block text-sm font-subheader text-y2k-violet-dark mb-1 font-semibold">Name</label>
                    <input id="reg_name" class="input-y2k @error('name') border-red-400 @enderror"
                           type="text" name="name" value="{{ old('name') }}" required autocomplete="name" />
                    @error('name')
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
        <div x-show="panel === 'about'" x-transition x-cloak class="mt-4 card-y2k">
            <h2 class="text-xl font-header text-y2k mb-4 text-center">💫 About Connectify</h2>
            <div class="space-y-4">
                <div class="flex items-start gap-3">
                    <span class="text-2xl">💫</span>
                    <div>
                        <h3 class="font-subheader text-y2k mb-1">Birth Chart</h3>
                        <p class="font-sans text-y2k-violet/80 text-sm">View your birth chart and astrological profile</p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="text-2xl">💫</span>
                    <div>
                        <h3 class="font-subheader text-y2k mb-1">Profile</h3>
                        <p class="font-sans text-y2k-violet/80 text-sm">Set your interests, MBTI, and match preferences</p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="text-2xl">🔮</span>
                    <div>
                        <h3 class="font-subheader text-y2k mb-1">Connect</h3>
                        <p class="font-sans text-y2k-violet/80 text-sm">Browse and match with like-minded people</p>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Footer -->
    <div class="mt-8 text-center text-xs text-y2k-violet font-sans animate-fade-in" style="animation-delay: 200ms">
        <p>🔒 Private • Secure • Free</p>
    </div>
@endsection
