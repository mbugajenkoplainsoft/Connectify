@extends('layouts.app')

@section('title', __('ui.admin.title') . ' • ' . config('app.name'))
@section('body-classes', 'relative')
@section('wrapper-classes', 'min-h-screen py-12 px-4 sm:px-6 lg:px-8 relative overflow-hidden')

@section('content')
<div class="max-w-3xl mx-auto relative z-10">

    {{-- Back --}}
    <a href="{{ route('hub') }}"
       class="inline-flex items-center gap-2 font-subheader text-y2k-violet/80 hover:text-y2k text-sm mb-8 transition-colors">
        {{ __('ui.common.back_to_hub') }}
    </a>

    {{-- Header --}}
    <div class="text-center mb-10 animate-fade-in">
        <h1 class="text-5xl font-header text-y2k drop-shadow-lg mb-2">{{ __('ui.admin.title') }}</h1>
        <p class="mt-2 font-subheader text-y2k-pink text-lg">{{ __('ui.admin.subtitle') }}</p>
    </div>

    {{-- Stats row --}}
    <div class="grid grid-cols-3 gap-4 mb-8 animate-fade-in" style="animation-delay:50ms">
        <div class="card-y2k text-center py-5">
            <p class="font-header text-y2k text-3xl">{{ $userCount }}</p>
            <p class="font-subheader text-y2k-violet/70 text-xs mt-1">{{ __('ui.admin.total_users') }}</p>
        </div>
        <div class="card-y2k text-center py-5">
            <p class="font-header text-y2k-pink text-3xl">{{ $pendingTags }}</p>
            <p class="font-subheader text-y2k-violet/70 text-xs mt-1">{{ __('ui.admin.pending_tags') }}</p>
        </div>
        <div class="card-y2k text-center py-5">
            <p class="font-header text-y2k-violet text-3xl">{{ $categoryCount }}</p>
            <p class="font-subheader text-y2k-violet/70 text-xs mt-1">{{ __('ui.admin.categories') }}</p>
        </div>
    </div>

    {{-- Action cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
        <a href="{{ route('hub.admin.users') }}"
           class="card-y2k animate-fade-in flex items-start gap-4 hover:scale-[1.02] transition-transform" style="animation-delay:100ms">
            <div class="text-4xl">🧑‍💼</div>
            <div>
                <p class="font-subheader text-y2k text-base">{{ __('ui.admin.manage_users') }}</p>
                <p class="font-sans text-y2k-violet/70 text-sm mt-1">{{ __('ui.admin.manage_users_desc') }}</p>
            </div>
        </a>

        <a href="{{ route('hub.admin.interests') }}"
           class="card-y2k animate-fade-in flex items-start gap-4 hover:scale-[1.02] transition-transform" style="animation-delay:150ms">
            <div class="text-4xl">🏷️</div>
            <div>
                <p class="font-subheader text-y2k-pink text-base">{{ __('ui.admin.manage_interests') }}</p>
                <p class="font-sans text-y2k-violet/70 text-sm mt-1">
                    {{ __('ui.admin.manage_interests_desc') }}
                    @if($pendingTags > 0)
                        <span class="ml-1 inline-block px-1.5 py-0.5 bg-y2k-pink text-white text-xs font-subheader rounded-y2k-full">{{ __('ui.admin.pending_badge', ['count' => $pendingTags]) }}</span>
                    @endif
                </p>
            </div>
        </a>
    </div>

</div>
@endsection
