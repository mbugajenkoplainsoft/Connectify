@extends('layouts.app')

@section('title', 'Access Restricted • '.config('app.name'))
@section('body-classes', 'relative')
@section('wrapper-classes', 'min-h-screen flex flex-col items-center justify-center px-4 py-12 relative overflow-hidden')

@section('content')
<div class="max-w-md w-full mx-auto relative z-10 text-center">

    <div class="card-y2k animate-fade-in">
        <div class="text-6xl mb-6">🔒</div>

        <h1 class="text-3xl font-header text-y2k drop-shadow-lg mb-3">Access Restricted</h1>

        <p class="font-sans text-y2k-violet/80 text-sm mb-4">
            Your account has been temporarily restricted by an administrator.
        </p>

        @if(Auth::user()->restricted_until)
            <div class="p-4 bg-amber-50 border border-amber-200 rounded-y2k mb-6">
                <p class="font-subheader text-amber-700 text-sm">
                    Restriction lifts on
                    <span class="font-header text-amber-800">
                        {{ Auth::user()->restricted_until->format('F j, Y \a\t g:i A') }}
                    </span>
                </p>
                <p class="font-sans text-amber-600/80 text-xs mt-1">
                    ({{ Auth::user()->restricted_until->diffForHumans() }})
                </p>
            </div>
        @endif

        <p class="font-sans text-y2k-violet/60 text-xs mb-8">
            If you believe this is a mistake, please contact support.
        </p>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                    class="px-6 py-2.5 font-subheader text-sm text-y2k-pink border border-y2k-pink/40 rounded-y2k hover:bg-y2k-pink/20 transition">
                🚪 Log Out
            </button>
        </form>
    </div>

</div>
@endsection
