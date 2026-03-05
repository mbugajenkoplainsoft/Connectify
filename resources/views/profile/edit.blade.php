@extends('layouts.app')

@section('title', 'Profile • '.config('app.name'))

@section('body-classes', 'relative')
@section('wrapper-classes', 'min-h-screen py-12 px-4 sm:px-6 lg:px-8 relative overflow-hidden')

@section('content')
    <div class="max-w-2xl mx-auto relative z-10">
        <!-- Header -->
        <div class="text-center mb-12 animate-fade-in">
            <h1 class="text-5xl font-header text-y2k drop-shadow-lg mb-2">✨ Profile Settings</h1>
            <p class="mt-2 font-subheader text-y2k-pink text-lg">Manage your account and preferences</p>
        </div>

        <!-- Profile Information Section -->
        <div class="card-y2k animate-fade-in space-y-6" style="animation-delay: 100ms">
            <div>
                <h2 class="text-2xl font-header text-y2k mb-6 flex items-center gap-2">
                    <span>👤</span> Profile Information
                </h2>
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <!-- Password Update Section -->
        <div class="card-y2k animate-fade-in space-y-6 mt-10" style="animation-delay: 150ms">
            <div>
                <h2 class="text-2xl font-header text-y2k mb-6 flex items-center gap-2">
                    <span>🔐</span> Update Password
                </h2>
                @include('profile.partials.update-password-form')
            </div>
        </div>

        <!-- Delete Account Section -->
        <div class="card-y2k animate-fade-in space-y-6 mt-10" style="animation-delay: 200ms">
            <div>
                <h2 class="text-2xl font-header text-y2k mb-6 flex items-center gap-2">
                    <span>🗑️</span> Delete Account
                </h2>
                @include('profile.partials.delete-user-form')
            </div>
        </div>

        <!-- Navigation Back -->
        <div class="mt-8 flex flex-col gap-3 justify-center animate-fade-in" style="animation-delay: 250ms">
            <a href="{{ route('hub') }}" 
               class="text-y2k-pink hover:text-y2k font-subheader transition flex items-center gap-1 justify-center rounded-y2k hover:bg-white/10 px-4 py-2">
                ← Back to Hub
            </a>
            
            <form method="POST" action="{{ route('logout') }}" class="w-full">
                @csrf
                <button type="submit"
                   class="w-full text-red-400 hover:text-red-300 font-subheader transition flex items-center gap-1 justify-center rounded-y2k hover:bg-red-500/10 px-4 py-2">
                    🚪 Log Out
                </button>
            </form>
        </div>
    </div>
@endsection
