@extends('layouts.app')

@section('title', __('ui.chat.title') . ' • ' . config('app.name'))

@push('head')
    <meta name="description" content="Chat with your matches on Connectify.">
    <style>
        @keyframes fadeIn { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
        .animate-fade-in { animation: fadeIn 0.45s ease forwards; }
    </style>
@endpush

@section('body-classes', 'relative')
@section('wrapper-classes', 'min-h-screen py-12 px-4 sm:px-6 lg:px-8 relative overflow-hidden')

@section('content')
<div class="max-w-2xl mx-auto relative z-10">

    {{-- Header --}}
    <div class="text-center mb-8 animate-fade-in">
        <h1 class="text-5xl font-header text-y2k drop-shadow-lg mb-2">{{ __('ui.chat.title') }}</h1>
        <p class="mt-2 font-subheader text-y2k-pink text-lg">{{ __('ui.chat.subtitle') }}</p>
    </div>

    {{-- Flash messages --}}
    @if(session('success'))
        <div class="mb-4 p-3 rounded-y2k bg-y2k-violet/20 border border-y2k-violet/40 font-sans text-sm text-y2k-violet animate-fade-in">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="mb-4 p-3 rounded-y2k bg-red-500/20 border border-red-400/40 font-sans text-sm text-red-300 animate-fade-in">
            {{ session('error') }}
        </div>
    @endif

    {{-- Back to Hub --}}
    <div class="mb-6 animate-fade-in">
        <a href="{{ route('hub') }}" class="font-sans text-sm text-y2k-violet/60 hover:text-y2k-violet transition">
            {{ __('ui.common.back_to_hub') }}
        </a>
    </div>

    {{-- Conversation list --}}
    @if($conversations->isEmpty())
        <div class="card-y2k animate-fade-in text-center" style="animation-delay: 80ms">
            <p class="font-subheader text-y2k-violet text-lg mb-2">{{ __('ui.chat.no_chats') }}</p>
            <p class="font-sans text-y2k-violet/60 text-sm mb-4">
                {!! nl2br(e(__('ui.chat.no_chats_hint'))) !!}
            </p>
            <a href="{{ route('connectify.index') }}" class="btn-gradient px-6 py-2 text-sm">
                {{ __('ui.chat.go_connectify') }}
            </a>
        </div>
    @else
        <div class="space-y-3">
            @foreach($conversations as $i => $item)
            @php
                $other    = $item['other_user'];
                $profile  = $other?->profile;
                $last     = $item['last_message'];
                $unread   = $item['unread'];
                $matching = $item['matching'];
                $otherName = $profile?->display_name ?? $other?->fname ?? 'User';
                $blockName = $profile?->display_name ?? $other?->fname ?? 'this user';
                $initial  = strtoupper(substr($otherName, 0, 1));
            @endphp

            <div class="card-y2k animate-fade-in group" style="animation-delay: {{ $i * 50 }}ms">
                <div class="flex items-center gap-4">

                    {{-- Avatar --}}
                    <div class="relative shrink-0">
                        <div class="w-12 h-12 rounded-full bg-linear-to-br from-y2k-violet to-y2k-pink flex items-center justify-center font-header text-white text-lg shadow-lg">
                            {{ $initial }}
                        </div>
                        @if($unread > 0)
                        <span class="absolute -top-1 -right-1 w-5 h-5 rounded-full bg-y2k-pink text-white text-[10px] font-bold flex items-center justify-center shadow">
                            {{ $unread > 9 ? '9+' : $unread }}
                        </span>
                        @endif
                    </div>

                    {{-- Info --}}
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="font-subheader text-y2k-violet text-base truncate">
                                {{ $otherName }}
                            </span>
                            @if($profile?->username)
                                <span class="font-sans text-y2k-violet/40 text-xs truncate">{{ $profile->username }}</span>
                            @endif
                        </div>

                        @if($last)
                            <p class="font-sans text-y2k-violet/55 text-sm truncate mt-0.5 {{ $unread > 0 ? 'font-semibold text-y2k-violet/80' : '' }}">
                                @if($last->gif_url)
                                    🎞 GIF
                                @else
                                    {{ \Illuminate\Support\Str::limit(strip_tags($last->body ?? ''), 50) }}
                                @endif
                            </p>
                        @else
                            <p class="font-sans text-y2k-violet/35 text-sm italic mt-0.5">{{ __('ui.chat.no_messages_yet') }}</p>
                        @endif
                    </div>

                    {{-- Timestamp --}}
                    @if($last)
                    <div class="shrink-0 text-right">
                        <span class="font-sans text-y2k-violet/40 text-xs">
                            {{ $last->created_at->diffForHumans(['short' => true]) }}
                        </span>
                    </div>
                    @endif
                </div>

                {{-- Action buttons --}}
                <div class="flex gap-2 mt-4 pt-3 border-t border-white/10">
                    <a href="{{ route('hub.chat.show', $matching->id) }}"
                       class="flex-1 text-center px-4 py-2 font-subheader text-sm btn-gradient rounded-y2k">
                        {{ __('ui.chat.open_chat') }}
                    </a>

                    {{-- Delete chat --}}
                    <form method="POST" action="{{ route('hub.chat.delete', $matching->id) }}" class="inline"
                          onsubmit="return confirm('{{ __('ui.chat.confirm_delete') }}')">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="px-3 py-2 font-subheader text-sm text-y2k-violet/50 border border-y2k-violet/20 rounded-y2k hover:bg-y2k-violet/10 hover:text-y2k-violet transition"
                                title="{{ __('ui.chat.delete_chat') }}">
                            🗑
                        </button>
                    </form>

                    {{-- Block user --}}
                    <form method="POST" action="{{ route('hub.chat.block', $matching->id) }}" class="inline"
                          onsubmit="return confirm('{{ __('ui.chat.confirm_block', ['name' => addslashes($blockName)]) }}')">
                        @csrf
                        <button type="submit"
                                class="px-3 py-2 font-subheader text-sm text-red-400/70 border border-red-400/20 rounded-y2k hover:bg-red-400/10 hover:text-red-400 transition"
                                title="{{ __('ui.chat.block_user') }}">
                            🚫
                        </button>
                    </form>
                </div>
            </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
