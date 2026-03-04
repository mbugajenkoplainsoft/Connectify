@extends('layouts.app')

@section('title', 'Dashboard • '.config('app.name'))

@section('body-classes', 'relative')
@section('wrapper-classes', 'min-h-screen py-12 px-4 sm:px-6 lg:px-8 relative overflow-hidden')

@section('content')
    <div class="max-w-7xl mx-auto relative z-10">
        <!-- Header -->
        <div class="text-center mb-12 animate-fade-in">
            <h1 class="text-5xl font-header text-y2k drop-shadow-lg mb-2">✨ Dashboard</h1>
            <p class="mt-2 font-subheader text-y2k-pink text-lg">Welcome back to your cosmic journey</p>
        </div>

        <!-- Main Content Card -->
        <div class="card-y2k animate-fade-in" style="animation-delay: 100ms">
            <div class="max-w-2xl mx-auto">
                <div class="text-center space-y-4">
                    <p class="font-subheader text-y2k text-xl">{{ __("You're logged in!") }}</p>
                    <p class="text-y2k-violet/80 font-sans text-sm">Explore your astrological profile and discover your cosmic blueprint</p>
                </div>

                <!-- Quick Actions Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-8">
                    <a href="{{ route('birthchart.input') }}" 
                       class="p-4 bg-y2k-blue/20 rounded-y2k hover:bg-y2k-blue/40 transition border border-y2k-violet/30 text-center">
                        <div class="font-subheader text-y2k mb-2">🔮 Birth Chart</div>
                        <p class="text-y2k-violet/80 font-sans text-sm">View your natal chart</p>
                    </a>

                    <a href="{{ route('profile.edit') }}" 
                       class="p-4 bg-y2k-pink/20 rounded-y2k hover:bg-y2k-pink/40 transition border border-y2k-pink/30 text-center">
                        <div class="font-subheader text-y2k-pink mb-2">👤 Profile</div>
                        <p class="text-y2k-violet/80 font-sans text-sm">Manage your account</p>
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
