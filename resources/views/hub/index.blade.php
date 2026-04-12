@extends('layouts.app')

@section('title', 'Hub • '.config('app.name'))

@section('body-classes', 'overflow-hidden')
@section('wrapper-classes', 'fixed inset-0 overflow-hidden')
@section('legal-footer-classes', 'fixed inset-x-0 bottom-0 z-30 px-4 pb-4')

@push('head')
<style>
    /* ── Override canvas opacity for the hub fluid effect ── */
    #animated-bg { opacity: 0.65 !important; }

    /* ── Hub scene root ── */
    #hub-scene {
        position: fixed;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        pointer-events: none;
    }

    /* ── Center crystal ── */
    #hub-center {
        position: relative;
        z-index: 5;
        text-align: center;
        pointer-events: none;
        opacity: 0; /* anime.js animates this in */
    }

    /* Pulsing ring behind the hub title */
    #hub-ring {
        position: absolute;
        inset: -28px;
        border-radius: 50%;
        border: 2px solid rgba(214, 37, 250, 0.45);
        box-shadow:
            0 0 30px rgba(214, 37, 250, 0.25),
            inset 0 0 30px rgba(214, 37, 250, 0.10);
        transition: border-color 0.5s ease;
        pointer-events: none;
    }

    /* ── Individual menu nodes ── */
    .hub-node {
        position: fixed;
        top: 0;
        left: 0;
        text-decoration: none;
        pointer-events: all;
        will-change: transform, opacity;
        opacity: 0; /* hidden until JS places & animates them */
        cursor: grab;
        user-select: none;
    }

    .hub-node:active {
        cursor: grabbing;
    }

    .hub-node-inner {
        background: rgba(255, 255, 255, 0.22);
        backdrop-filter: blur(18px);
        -webkit-backdrop-filter: blur(18px);
        border: 1px solid rgba(255, 255, 255, 0.45);
        border-radius: 18px;
        padding: 1.1rem 1.4rem;
        text-align: center;
        min-width: 148px;
        max-width: 180px;
        box-shadow: 0 4px 20px rgba(68, 33, 245, 0.10);
        transition: box-shadow 0.35s ease, border-color 0.35s ease, background 0.35s ease;
    }

    .hub-node-description {
        color: color-mix(in srgb, var(--color-y2k-violet) 72%, var(--text-primary) 28%);
    }

    /* Glow when this node is the active selection */
    .hub-node--active .hub-node-inner {
        background: rgba(255, 255, 255, 0.35);
        border-color: rgba(214, 37, 250, 0.65);
        box-shadow:
            0 0 0 1px rgba(214, 37, 250, 0.35),
            0 0 28px rgba(214, 37, 250, 0.35),
            0 4px 24px rgba(68, 33, 245, 0.20);
    }

    /* ── Logout button ── */
    #hub-logout {
        position: fixed;
        bottom: 4.25rem;
        left: 50%;
        transform: translateX(-50%);
        z-index: 20;
        pointer-events: all;
    }

    html.motion-reduce #hub-center,
    html.motion-reduce .hub-node {
        opacity: 1 !important;
        transform: none !important;
    }

    html.motion-reduce #hub-ring {
        opacity: 0.35;
        transform: none !important;
    }

    html.motion-reduce .hub-node,
    html.motion-reduce .hub-node:active {
        cursor: pointer;
    }

    @media (prefers-reduced-motion: reduce) {
        #hub-center,
        .hub-node {
            opacity: 1;
            transform: none !important;
        }

        #hub-ring {
            opacity: 0.35;
            transform: none !important;
        }

        .hub-node,
        .hub-node:active {
            cursor: pointer;
        }
    }
</style>
@endpush

@section('content')

{{-- Scene root (pointer-events off so canvas / body clicks pass through) --}}
<div id="hub-scene">

    {{-- Central HUB title --}}
    <div id="hub-center">
        <div id="hub-ring"></div>
        <h1 class="font-header text-y2k drop-shadow-lg select-none"
            style="font-size: clamp(3.5rem, 10vw, 7rem); line-height: 1;">HUB</h1>
        <p class="font-subheader text-y2k-pink select-none"
           style="font-size: clamp(0.65rem, 1.5vw, 0.9rem); margin-top: 0.5rem; letter-spacing: 0.05em;">
            {{ Auth::user()->fname }}
        </p>
    </div>

    {{-- ── Menu nodes (positioned radially by JS) ── --}}

    <a href="{{ route('hub.profile.index') }}" class="hub-node" data-hub-slot="profile">
        <div class="hub-node-inner">
            <div style="font-size: 2rem; line-height: 1; margin-bottom: 0.5rem;">👤</div>
            <div class="font-subheader text-y2k-pink" style="font-size: 0.85rem;">{{ __('ui.hub.profile_label') }}</div>
            <p class="font-sans hub-node-description" style="font-size: 0.7rem; margin-top: 0.3rem; line-height: 1.3;">
                {{ __('ui.hub.profile_desc') }}
            </p>
        </div>
    </a>

    <a href="{{ route('connectify.index') }}" class="hub-node" data-hub-slot="connectify">
        <div class="hub-node-inner">
            <div style="font-size: 2rem; line-height: 1; margin-bottom: 0.5rem;">💫</div>
            <div class="font-subheader text-y2k" style="font-size: 0.85rem;">{{ __('ui.hub.connectify_label') }}</div>
            <p class="font-sans hub-node-description" style="font-size: 0.7rem; margin-top: 0.3rem; line-height: 1.3;">
                {{ __('ui.hub.connectify_desc') }}
            </p>
        </div>
    </a>

    <a href="{{ route('hub.chat.index') }}" class="hub-node" data-hub-slot="chat">
        <div class="hub-node-inner">
            <div style="font-size: 2rem; line-height: 1; margin-bottom: 0.5rem;">💬</div>
            <div class="font-subheader text-y2k-violet" style="font-size: 0.85rem;">{{ __('ui.hub.chat_label') }}</div>
            <p class="font-sans hub-node-description" style="font-size: 0.7rem; margin-top: 0.3rem; line-height: 1.3;">
                {{ __('ui.hub.chat_desc') }}
            </p>
        </div>
    </a>

    @if(Auth::user()->isAdmin())
    <a href="{{ route('hub.admin.index') }}" class="hub-node" data-hub-slot="admin">
        <div class="hub-node-inner">
            <div style="font-size: 2rem; line-height: 1; margin-bottom: 0.5rem;">🛡️</div>
            <div class="font-subheader text-y2k-magenta" style="font-size: 0.85rem;">{{ __('ui.hub.admin_label') }}</div>
            <p class="font-sans hub-node-description" style="font-size: 0.7rem; margin-top: 0.3rem; line-height: 1.3;">
                {{ __('ui.hub.admin_desc') }}
            </p>
        </div>
    </a>
    @endif

</div>

{{-- Logout sits outside the scene so it's always clickable --}}
<form id="hub-logout" method="POST" action="{{ route('logout') }}">
    @csrf
    <button type="submit"
            class="font-subheader text-y2k-pink border border-y2k-pink/40 rounded-y2k transition hover:bg-y2k-pink/20"
            style="font-size: 0.78rem; padding: 0.45rem 1.25rem; letter-spacing: 0.04em;">
        {{ __('ui.hub.logout') }}
    </button>
</form>

@endsection

@push('scripts')
    <script>window.__hubJustLoggedIn = @json(session()->pull('just_logged_in', false));</script>
    @vite(['resources/js/hub-scene.js'])
@endpush
