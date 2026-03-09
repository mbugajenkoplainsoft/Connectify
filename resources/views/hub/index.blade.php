@extends('layouts.app')

@section('title', 'Hub • '.config('app.name'))

@section('body-classes', 'relative')
@section('wrapper-classes', 'min-h-screen py-12 px-4 sm:px-6 lg:px-8 relative overflow-hidden')

@section('content')
    <div class="max-w-7xl mx-auto relative z-10">
        <!-- Header -->
        <div class="text-center mb-12 animate-fade-in">
            <h1 class="text-5xl font-header text-y2k drop-shadow-lg mb-2">HUB</h1>
            <p class="mt-2 font-subheader text-y2k-pink text-lg">Welcome back, find your next connection</p>
        </div>

        <!-- Main Content Card -->
        <div class="card-y2k animate-fade-in" style="animation-delay: 100ms">
            <div class="max-w-2xl mx-auto">
                <div class="text-center space-y-4">
                    <p class="font-subheader text-y2k text-xl">{{ __("You're logged in, :name!", ['name' => Auth::user()->name]) }}</p>
                    <p class="text-y2k-violet/80 font-sans text-sm">Browse matches, update your profile, and discover people who share your interests</p>
                </div>

                <!-- Quick Actions Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-8 mt-8">
                    <a href="{{ route('hub.profile.index') }}"
                       class="p-4 bg-y2k-pink/20 rounded-y2k hover:bg-y2k-pink/40 transition border border-y2k-pink/30 text-center">
                        <div class="font-subheader text-y2k-pink mb-2">👤 Profile</div>
                        <p class="text-y2k-violet/80 font-sans text-sm">Manage your account</p>
                    </a>

                    <a href="{{ route('connectify.index') }}"
                       class="p-4 bg-y2k-violet/20 rounded-y2k hover:bg-y2k-violet/40 transition border border-y2k-violet/30 text-center">
                        <div class="font-subheader text-y2k mb-2">💫 Connectify</div>
                        <p class="text-y2k-violet/80 font-sans text-sm">Discover your cosmic compatibility with others</p>
                    </a>

                    <a href="{{ route('hub.chat.index') }}"
                       class="p-4 bg-y2k-pink/20 rounded-y2k hover:bg-y2k-pink/40 transition border border-y2k-pink/30 text-center sm:col-span-2">
                        <div class="font-subheader text-y2k-pink mb-2">💬 Chat</div>
                        <p class="text-y2k-violet/80 font-sans text-sm">Message your matched connections</p>
                    </a>

                    @if(Auth::user()->isAdmin())
                    <a href="{{ route('hub.admin.index') }}"
                       class="p-4 bg-y2k/10 rounded-y2k hover:bg-y2k/20 transition border border-y2k/30 text-center sm:col-span-2">
                        <div class="font-subheader text-y2k mb-2">🛡️ Admin Panel</div>
                        <p class="text-y2k-violet/80 font-sans text-sm">Manage users, interests, and site content</p>
                    </a>
                    @endif
                </div>

                <!-- Logout -->
                <div class="mt-8 text-center">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="px-6 py-2 font-subheader text-sm text-y2k-pink border border-y2k-pink/40 rounded-y2k hover:bg-y2k-pink/20 transition">
                            🚪 Log Out
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection