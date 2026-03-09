@extends('layouts.app')

@section('title', ($otherUser?->profile?->display_name ?? 'Chat') . ' • ' . config('app.name'))

@push('head')
<style>
    @keyframes fadeIn  { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes fadeUp  { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    .animate-fade-in  { animation: fadeIn 0.4s ease forwards; }
    .msg-bubble { animation: fadeUp 0.3s ease forwards; }

    /* Message bubbles */
    .bubble-me    { background: linear-gradient(135deg, #4421F5, #9333ea, #D625FA); color: #fff; border-radius: 18px 18px 4px 18px; }
    .bubble-them  { background: rgba(255,255,255,0.07); border: 1px solid rgba(255,255,255,0.12); color: #c4b5fd; border-radius: 18px 18px 18px 4px; }

    /* Markdown rendered output */
    .md-content strong { font-weight: 700; }
    .md-content em     { font-style: italic; }
    .md-content s, .md-content del { text-decoration: line-through; }
    .md-content code   { background: rgba(255,255,255,0.15); padding: 1px 5px; border-radius: 4px; font-size: 0.85em; font-family: monospace; }
    .md-content pre    { background: rgba(0,0,0,0.3); padding: 8px; border-radius: 8px; overflow-x: auto; margin: 4px 0; }
    .md-content pre code { background: none; padding: 0; }
    .md-content ul, .md-content ol { padding-left: 1.2em; margin: 4px 0; }
    .md-content li     { list-style-type: disc; }
    .md-content ol li  { list-style-type: decimal; }
    .md-content a      { text-decoration: underline; opacity: 0.8; }
    .md-content blockquote { border-left: 3px solid rgba(255,255,255,0.3); padding-left: 8px; margin: 4px 0; opacity: 0.7; }

    /* Giphy picker */
    #giphy-panel { max-height: 280px; overflow-y: auto; }
    .giphy-thumb { cursor: pointer; border-radius: 8px; transition: transform 0.15s ease, box-shadow 0.15s ease; }
    .giphy-thumb:hover { transform: scale(1.04); box-shadow: 0 0 12px rgba(214,37,250,0.6); }

    /* Message scroll area */
    #messages-area { scroll-behavior: smooth; }

    /* Markdown toolbar */
    .md-btn { padding: 2px 6px; border-radius: 4px; font-size: 12px; background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.15); color: #c4b5fd; cursor: pointer; transition: background 0.15s; }
    .md-btn:hover { background: rgba(255,255,255,0.12); }

    /* GIF preview in form */
    #gif-preview-wrap { background: rgba(0,0,0,0.3); border-radius: 10px; overflow: hidden; display: inline-block; }
</style>
@endpush

@section('body-classes', 'relative')
@section('wrapper-classes', 'min-h-screen flex flex-col py-6 px-4 sm:px-6 lg:px-8 relative overflow-hidden')

@section('content')
<div class="max-w-2xl mx-auto w-full relative z-10 flex flex-col flex-1">

    {{-- ── Header ───────────────────────────────────────────────── --}}
    <div class="flex items-center gap-3 mb-4 animate-fade-in">
        <a href="{{ route('hub.chat.index') }}" class="font-sans text-sm text-y2k-violet/60 hover:text-y2k-violet transition shrink-0">
            ← Back
        </a>

        {{-- Avatar --}}
        <div class="w-10 h-10 rounded-full bg-gradient-to-br from-y2k-violet to-y2k-pink flex items-center justify-center font-header text-white text-base shadow-lg shrink-0">
            {{ strtoupper(substr($otherUser?->profile?->display_name ?? $otherUser?->name ?? '?', 0, 1)) }}
        </div>

        <div class="flex-1 min-w-0">
            <h2 class="font-subheader text-y2k-violet text-lg leading-tight truncate">
                {{ $otherUser?->profile?->display_name ?? $otherUser?->name ?? 'Unknown' }}
            </h2>
            @if($otherUser?->profile?->username)
                <p class="font-sans text-y2k-violet/40 text-xs">{{ $otherUser->profile->username }}</p>
            @endif
        </div>

        {{-- Options dropdown --}}
        <div class="shrink-0 relative" x-data="{ open: false }">
            <button @click="open = !open"
                    class="px-3 py-1.5 font-sans text-xs text-y2k-violet/60 border border-y2k-violet/20 rounded-y2k hover:bg-y2k-violet/10 hover:text-y2k-violet transition">
                ⋯
            </button>
            <div x-show="open" @click.outside="open = false" x-transition
                 class="absolute right-0 mt-1 w-44 bg-y2k-gradient border border-y2k-violet/30 rounded-y2k shadow-xl z-50 overflow-hidden">
                <form method="POST" action="{{ route('hub.chat.delete', $matching->id) }}"
                      onsubmit="return confirm('Delete this chat? All messages will be permanently removed.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="w-full text-left px-4 py-2.5 font-sans text-sm text-y2k-violet/70 hover:bg-y2k-violet/10 hover:text-y2k-violet transition">
                        🗑 Delete Chat
                    </button>
                </form>
                <form method="POST" action="{{ route('hub.chat.block', $matching->id) }}"
                      onsubmit="return confirm('Block {{ addslashes($otherUser?->profile?->display_name ?? $otherUser?->name ?? 'this user') }}? This will remove the match and all messages.')">
                    @csrf
                    <button type="submit"
                            class="w-full text-left px-4 py-2.5 font-sans text-sm text-red-400/70 hover:bg-red-400/10 hover:text-red-400 transition">
                        🚫 Block User
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- ── Messages ──────────────────────────────────────────────── --}}
    <div class="card-y2k flex-1 overflow-hidden flex flex-col animate-fade-in" style="min-height: 400px; max-height: 60vh">
        <div id="messages-area" class="flex-1 overflow-y-auto p-4 space-y-3">

            @if($messages->isEmpty())
                <div class="flex items-center justify-center h-full">
                    <p class="font-sans text-y2k-violet/40 text-sm text-center">
                        No messages yet.<br>Say hello! ✨
                    </p>
                </div>
            @else
                @foreach($messages as $msg)
                @php
                    $isMe    = $msg->sender_id === Auth::id();
                    $profile = $msg->sender?->profile;
                    $initial = strtoupper(substr($profile?->display_name ?? $msg->sender?->name ?? '?', 0, 1));
                @endphp
                <div class="flex items-end gap-2 msg-bubble {{ $isMe ? 'flex-row-reverse' : 'flex-row' }}">

                    {{-- Avatar --}}
                    <div class="w-7 h-7 rounded-full bg-gradient-to-br {{ $isMe ? 'from-y2k-pink to-y2k-violet' : 'from-y2k-violet to-y2k-pink' }} flex items-center justify-center font-header text-white text-xs shrink-0 shadow">
                        {{ $initial }}
                    </div>

                    {{-- Bubble --}}
                    <div class="{{ $isMe ? 'bubble-me' : 'bubble-them' }} px-4 py-2.5 max-w-[75%] shadow-md">

                        @if($msg->gif_url)
                            <img src="{{ $msg->gif_url }}"
                                 alt="GIF"
                                 loading="lazy"
                                 class="max-w-[220px] rounded-lg block">
                        @endif

                        @if($msg->body)
                            <div class="md-content font-sans text-sm leading-relaxed rendered-msg"
                                 data-raw="{{ e($msg->body) }}"></div>
                        @endif

                        <div class="text-[10px] mt-1 {{ $isMe ? 'text-white/50 text-right' : 'text-y2k-violet/35' }}">
                            {{ $msg->created_at->format('g:i A') }}
                            @if($isMe && $msg->read_at)
                                · Read
                            @endif
                        </div>
                    </div>
                </div>
                @endforeach
            @endif
        </div>
    </div>

    {{-- ── Compose ───────────────────────────────────────────────── --}}
    <div class="mt-3 animate-fade-in" style="animation-delay: 100ms">

        {{-- GIF preview (shown when user selects a GIF) --}}
        <div id="gif-preview-container" class="mb-2 hidden">
            <div class="flex items-start gap-2">
                <div id="gif-preview-wrap">
                    <img id="gif-preview-img" src="" alt="Selected GIF" class="max-h-28 rounded-lg block">
                </div>
                <button type="button" onclick="clearGif()"
                        class="mt-1 text-y2k-violet/50 hover:text-y2k-violet transition font-sans text-xs">
                    ✕ Remove
                </button>
            </div>
        </div>

        {{-- Errors --}}
        @if($errors->any())
            <div class="mb-2 p-2 rounded-y2k bg-red-500/20 border border-red-400/30 font-sans text-xs text-red-300">
                {{ $errors->first() }}
            </div>
        @endif

        <form id="chat-form" method="POST" action="{{ route('hub.chat.store', $matching->id) }}">
            @csrf
            <input type="hidden" name="gif_url" id="gif_url_input">

            {{-- Markdown toolbar --}}
            <div class="flex gap-1 mb-1.5 flex-wrap">
                <button type="button" class="md-btn font-bold" onclick="wrapSelection('**', '**')" title="Bold">B</button>
                <button type="button" class="md-btn italic" onclick="wrapSelection('*', '*')" title="Italic">I</button>
                <button type="button" class="md-btn line-through" onclick="wrapSelection('~~', '~~')" title="Strikethrough">S</button>
                <button type="button" class="md-btn" onclick="wrapSelection('`', '`')" title="Code">⌨</button>
                <button type="button" class="md-btn" onclick="wrapSelection('> ', '')" title="Quote">❝</button>
                <div class="flex-1"></div>
                <button type="button" id="giphy-toggle-btn"
                        class="md-btn px-2"
                        onclick="toggleGiphyPanel()"
                        title="Add GIF">
                    🎞 GIF
                </button>
            </div>

            {{-- Giphy search panel --}}
            <div id="giphy-panel-wrap" class="hidden mb-2">
                <div class="p-3 bg-white/5 border border-y2k-violet/20 rounded-y2k">
                    <div class="flex gap-2 mb-2">
                        <input type="text" id="giphy-search-input"
                               placeholder="Search GIFs…"
                               class="flex-1 bg-white/5 border border-y2k-violet/30 rounded-y2k text-y2k-violet font-sans text-sm px-3 py-1.5 focus:outline-none focus:border-y2k-pink/60 transition"
                               onkeydown="if(event.key==='Enter'){event.preventDefault();searchGiphy();}">
                        <button type="button" onclick="searchGiphy()"
                                class="px-3 py-1.5 font-subheader text-xs btn-gradient rounded-y2k">
                            Search
                        </button>
                    </div>
                    <div id="giphy-panel" class="grid grid-cols-3 gap-1.5">
                        <p class="col-span-3 font-sans text-y2k-violet/40 text-xs text-center py-4">
                            Search for a GIF above ✨
                        </p>
                    </div>
                    <p class="text-[10px] font-sans text-y2k-violet/30 text-right mt-1">Powered by GIPHY</p>
                </div>
            </div>

            {{-- Text input + send --}}
            <div class="flex gap-2">
                <textarea
                    id="message-body"
                    name="body"
                    rows="2"
                    placeholder="Type a message… Markdown supported (**bold**, *italic*, ~~strike~~, \`code\`)"
                    class="flex-1 bg-white/5 border border-y2k-violet/30 rounded-y2k text-y2k-violet font-sans text-sm px-4 py-2.5 focus:outline-none focus:border-y2k-pink/60 transition resize-none"
                    onkeydown="handleEnter(event)"
                >{{ old('body') }}</textarea>

                <button type="submit"
                        class="shrink-0 px-5 py-2 btn-gradient font-subheader text-sm rounded-y2k self-end">
                    Send ✦
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
{{-- marked.js for Markdown rendering --}}
<script src="https://cdn.jsdelivr.net/npm/marked@12.0.0/marked.min.js"></script>
{{-- DOMPurify for XSS sanitization --}}
<script src="https://cdn.jsdelivr.net/npm/dompurify@3.1.6/dist/purify.min.js"></script>

<script>
    // ────────────── MARKDOWN RENDERING ──────────────────────────
    document.addEventListener('DOMContentLoaded', function () {
        marked.setOptions({
            breaks: true,
            gfm: true,
            mangle: false,
            headerIds: false,
        });

        // Render all messages
        document.querySelectorAll('.rendered-msg').forEach(function (el) {
            const raw  = el.getAttribute('data-raw') || '';
            const html = DOMPurify.sanitize(marked.parse(raw), {
                ALLOWED_TAGS: ['strong','em','s','del','code','pre','ul','ol','li','a','blockquote','p','br','span'],
                ALLOWED_ATTR: ['href','target','rel'],
            });
            el.innerHTML = html;
            // Open links in new tab safely
            el.querySelectorAll('a').forEach(a => {
                a.setAttribute('target', '_blank');
                a.setAttribute('rel', 'noopener noreferrer');
            });
        });

        scrollToBottom();

        // Live markdown preview label
        const ta = document.getElementById('message-body');
        if (ta) {
            ta.addEventListener('paste', () => setTimeout(() => {}, 0));
        }
    });

    function scrollToBottom() {
        const area = document.getElementById('messages-area');
        if (area) area.scrollTop = area.scrollHeight;
    }

    // Send on Ctrl+Enter or Cmd+Enter
    function handleEnter(e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
            e.preventDefault();
            document.getElementById('chat-form').submit();
        }
    }

    // ────────────── MARKDOWN TOOLBAR ────────────────────────────
    function wrapSelection(before, after) {
        const ta    = document.getElementById('message-body');
        const start = ta.selectionStart;
        const end   = ta.selectionEnd;
        const sel   = ta.value.substring(start, end) || 'text';
        ta.value    = ta.value.substring(0, start) + before + sel + after + ta.value.substring(end);
        ta.focus();
        ta.selectionStart = start + before.length;
        ta.selectionEnd   = start + before.length + sel.length;
    }

    // ────────────── GIPHY INTEGRATION ───────────────────────────
    const GIPHY_KEY    = @json(config('services.giphy.key'));
    const GIPHY_API    = 'https://api.giphy.com/v1/gifs/search';
    let selectedGifUrl = null;

    function toggleGiphyPanel() {
        const wrap = document.getElementById('giphy-panel-wrap');
        wrap.classList.toggle('hidden');
        if (!wrap.classList.contains('hidden')) {
            document.getElementById('giphy-search-input').focus();
        }
    }

    async function searchGiphy() {
        const q = document.getElementById('giphy-search-input').value.trim();
        if (!q) return;

        const panel = document.getElementById('giphy-panel');
        panel.innerHTML = '<p class="col-span-3 font-sans text-y2k-violet/40 text-xs text-center py-4">Searching…</p>';

        try {
            const url = `${GIPHY_API}?api_key=${encodeURIComponent(GIPHY_KEY)}&q=${encodeURIComponent(q)}&limit=12&rating=g`;
            const res  = await fetch(url);
            if (!res.ok) throw new Error('Giphy request failed');
            const json = await res.json();

            if (!json.data || json.data.length === 0) {
                panel.innerHTML = '<p class="col-span-3 font-sans text-y2k-violet/40 text-xs text-center py-4">No GIFs found.</p>';
                return;
            }

            panel.innerHTML = '';
            json.data.forEach(gif => {
                const thumb   = gif.images.fixed_height_small?.url || gif.images.preview_gif?.url;
                const full    = gif.images.fixed_height?.url || gif.images.original?.url;
                const img     = document.createElement('img');
                img.src       = thumb;
                img.alt       = gif.title || 'GIF';
                img.className = 'giphy-thumb w-full h-20 object-cover';
                img.onclick   = () => selectGif(full);
                panel.appendChild(img);
            });
        } catch (err) {
            panel.innerHTML = '<p class="col-span-3 font-sans text-red-400/60 text-xs text-center py-4">Failed to load GIFs. Please try again.</p>';
            console.error(err);
        }
    }

    function selectGif(url) {
        selectedGifUrl = url;
        document.getElementById('gif_url_input').value = url;
        document.getElementById('gif-preview-img').src = url;
        document.getElementById('gif-preview-container').classList.remove('hidden');
        document.getElementById('giphy-panel-wrap').classList.add('hidden');
    }

    function clearGif() {
        selectedGifUrl = null;
        document.getElementById('gif_url_input').value = '';
        document.getElementById('gif-preview-img').src = '';
        document.getElementById('gif-preview-container').classList.add('hidden');
    }

    // ────────────── AUTO-SCROLL ──────────────────────────────────
    @if(session('scrollToBottom'))
    window.addEventListener('load', scrollToBottom);
    @endif
</script>
@endpush
