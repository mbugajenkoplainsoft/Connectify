@extends('layouts.app')

@section('title', ($otherUser?->profile?->display_name ?? $otherUser?->fname ?? 'Chat') . ' • ' . config('app.name'))

@push('head')
<style>
    @keyframes fadeIn  { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes fadeUp  { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    .animate-fade-in  { animation: fadeIn 0.4s ease forwards; }
    .msg-bubble { animation: fadeUp 0.3s ease forwards; }

    /* Message bubbles */
    .bubble-me    { background: linear-gradient(135deg, #4421F5, #9333ea, #D625FA); color: #fff; border-radius: 18px 18px 4px 18px; }
    .bubble-them  { background: rgba(155,66,245,0.12); border: 1px solid rgba(155,66,245,0.25); color: #d4bbff; border-radius: 18px 18px 18px 4px; }

    /* Markdown rendered output */
    .md-content strong {
        font-family: ui-sans-serif, system-ui, sans-serif;
        font-weight: 700;
        letter-spacing: 0.01em;
    }
    .md-content em {
        font-family: Georgia, serif;
        font-style: italic;
    }
    .md-content strong em,
    .md-content em strong {
        font-family: Georgia, serif;
        font-weight: 700;
        font-style: italic;
    }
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
    #giphy-panel { max-height: 280px; overflow-y: auto; scrollbar-width: thin; scrollbar-color: #9B42F5 rgba(155,66,245,0.15); }
    #giphy-panel::-webkit-scrollbar { width: 6px; }
    #giphy-panel::-webkit-scrollbar-track { background: rgba(155,66,245,0.1); border-radius: 9999px; }
    #giphy-panel::-webkit-scrollbar-thumb { background: #9B42F5; border-radius: 9999px; }
    #giphy-panel::-webkit-scrollbar-thumb:hover { background: #D625FA; }
    .giphy-thumb { cursor: pointer; border-radius: 8px; transition: transform 0.15s ease, box-shadow 0.15s ease; }
    .giphy-thumb:hover { transform: scale(1.04); box-shadow: 0 0 12px rgba(214,37,250,0.6); }
    .giphy-thumb.selected { outline: 2px solid #D625FA; box-shadow: 0 0 0 2px rgba(214,37,250,0.25); }

    /* Message scroll area */
    #messages-area { scroll-behavior: smooth; scrollbar-width: thin; scrollbar-color: #9B42F5 rgba(155,66,245,0.1); }
    #messages-area::-webkit-scrollbar { width: 6px; }
    #messages-area::-webkit-scrollbar-track { background: rgba(155,66,245,0.08); border-radius: 9999px; }
    #messages-area::-webkit-scrollbar-thumb { background: linear-gradient(180deg, #9B42F5, #D625FA); border-radius: 9999px; }
    #messages-area::-webkit-scrollbar-thumb:hover { background: #D625FA; }

    /* Formatting toolbar */
    #format-toolbar { background: transparent; }
    .fmt-btn {
        display: inline-flex; align-items: center; justify-content: center;
        min-width: 34px; height: 32px; padding: 0 10px;
        border-radius: var(--radius-y2k-xl, 9999px);
        font-size: 14px; line-height: 1; font-family: var(--font-subheader);
        color: #fff;
        background: linear-gradient(135deg, #4421F5 0%, #9B42F5 50%, #D625FA 100%);
        background-size: 200% 200%;
        border: none;
        box-shadow: 0 4px 14px rgba(68,33,245,0.25), 0 0 20px rgba(214,37,250,0.1);
        cursor: pointer;
        transition: all 0.3s ease; user-select: none;
    }
    .fmt-btn:hover {
        box-shadow: 0 6px 20px rgba(68,33,245,0.4), 0 0 30px rgba(214,37,250,0.25);
        animation: gradientShift 6s ease infinite;
    }
    .fmt-btn:active { box-shadow: 0 4px 14px rgba(68,33,245,0.25), 0 0 20px rgba(214,37,250,0.1); }
    .fmt-sep { width: 1px; height: 20px; background: rgba(155,66,245,0.35); flex-shrink: 0; margin: 0 2px; }
    .fmt-gif {
        font-size: 11px !important; font-weight: 800 !important; letter-spacing: 0.07em; padding: 0 14px !important;
    }
    .fmt-gif.gif-open {
        box-shadow: 0 0 18px rgba(214,37,250,0.6), 0 4px 14px rgba(68,33,245,0.4) !important;
    }
    .fmt-btn:disabled {
        opacity: 0.55;
        cursor: not-allowed;
        animation: none !important;
        box-shadow: 0 4px 14px rgba(68,33,245,0.18), 0 0 12px rgba(214,37,250,0.08);
    }

    /* GIF Panel — smooth slide-down via CSS grid trick */
    #giphy-panel-wrap {
        display: grid;
        grid-template-rows: 0fr;
        transition: grid-template-rows 0.28s cubic-bezier(0.4, 0, 0.2, 1),
                    margin-bottom   0.28s cubic-bezier(0.4, 0, 0.2, 1);
        margin-bottom: 0;
    }
    #giphy-panel-wrap.gif-open {
        grid-template-rows: 1fr;
        margin-bottom: 10px;
    }
    #giphy-panel-inner { overflow: hidden; min-height: 0; }

    /* GIF preview in form */
    #gif-preview-wrap { background: rgba(0,0,0,0.3); border-radius: 10px; overflow: hidden; display: inline-block; }
</style>
@endpush

@section('body-classes', 'relative')
@section('wrapper-classes', 'min-h-screen flex flex-col py-6 px-4 sm:px-6 lg:px-8 relative overflow-hidden')

@section('content')
@php
    $currentUserInitial = strtoupper(substr(Auth::user()?->profile?->display_name ?? Auth::user()?->fname ?? '?', 0, 1));
    $otherUserName = $otherUser?->profile?->display_name ?? $otherUser?->fname ?? 'User';
    $otherUserBlockName = $otherUser?->profile?->display_name ?? $otherUser?->fname ?? 'this user';
@endphp
<div class="max-w-2xl mx-auto w-full relative z-10 flex flex-col flex-1">

    {{-- ── Header ───────────────────────────────────────────────── --}}
    <div class="flex items-center gap-3 mb-4 animate-fade-in">
        <a href="{{ route('hub.chat.index') }}" class="font-sans text-sm text-y2k-violet/60 hover:text-y2k-violet transition shrink-0">
            ← {{ __('ui.chat.back') }}
        </a>

        {{-- Avatar --}}
        <div class="w-10 h-10 rounded-full bg-linear-to-br from-y2k-violet to-y2k-pink flex items-center justify-center font-header text-white text-base shadow-lg shrink-0">
            {{ strtoupper(substr($otherUserName, 0, 1)) }}
        </div>

        <div class="flex-1 min-w-0">
            <h2 class="font-subheader text-y2k-violet text-lg leading-tight truncate">
                {{ $otherUserName }}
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
                      onsubmit="return confirm('{{ __('ui.chat.confirm_delete') }}')">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="w-full text-left px-4 py-2.5 font-sans text-sm text-y2k-violet/70 hover:bg-y2k-violet/10 hover:text-y2k-violet transition">
                        {{ __('ui.chat.delete_chat_menu') }}
                    </button>
                </form>
                <form method="POST" action="{{ route('hub.chat.block', $matching->id) }}"
                      onsubmit="return confirm('{{ __('ui.chat.confirm_block', ['name' => addslashes($otherUserBlockName)]) }}')">
                    @csrf
                    <button type="submit"
                            class="w-full text-left px-4 py-2.5 font-sans text-sm text-red-400/70 hover:bg-red-400/10 hover:text-red-400 transition">
                        {{ __('ui.chat.block_user_menu') }}
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- ── Messages ──────────────────────────────────────────────── --}}
    <div class="card-y2k flex-1 overflow-hidden flex flex-col animate-fade-in" style="min-height: 400px; max-height: 60vh; transform: none !important; transition: box-shadow 0.3s ease !important;">
        <div id="messages-area"
             class="flex-1 overflow-y-auto p-4 space-y-3"
             data-current-user-initial="{{ $currentUserInitial }}">

            @if($messages->isEmpty())
                <div id="empty-chat-state" class="flex items-center justify-center h-full">
                    <p class="font-sans text-y2k-violet/40 text-sm text-center">
                        {!! nl2br(e(__('ui.chat.no_messages_say_hello'))) !!}
                    </p>
                </div>
            @else
                @foreach($messages as $msg)
                @php
                    $isMe    = $msg->sender_id === Auth::id();
                    $profile = $msg->sender?->profile;
                    $initial = strtoupper(substr($profile?->display_name ?? '?', 0, 1));
                @endphp
                <div class="flex items-end gap-2 msg-bubble {{ $isMe ? 'flex-row-reverse' : 'flex-row' }}">

                    {{-- Avatar --}}
                    <div class="w-7 h-7 rounded-full bg-linear-to-br {{ $isMe ? 'from-y2k-pink to-y2k-violet' : 'from-y2k-violet to-y2k-pink' }} flex items-center justify-center font-header text-white text-xs shrink-0 shadow">
                        {{ $initial }}
                    </div>

                    {{-- Bubble --}}
                    <div class="{{ $isMe ? 'bubble-me' : 'bubble-them' }} px-4 py-2.5 max-w-[75%] shadow-md">

                        @if($msg->gif_url)
                            <img src="{{ $msg->gif_url }}"
                                 alt="GIF"
                                 referrerpolicy="no-referrer"
                                 loading="lazy"
                                 class="max-w-55 rounded-lg block">
                        @endif

                        @if($msg->body)
                            <div class="md-content font-sans text-sm leading-relaxed rendered-msg"
                                 data-raw="{{ $msg->body }}"></div>
                        @endif

                        <div class="text-[10px] mt-1 {{ $isMe ? 'text-white/50 text-right' : 'text-y2k-violet/35' }}">
                            {{ $msg->created_at->format('g:i A') }}
                            @if($isMe && $msg->read_at)
                                · {{ __('ui.chat.read_indicator') }}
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
                    <img id="gif-preview-img" src="" alt="Selected GIF" referrerpolicy="no-referrer" class="max-h-28 rounded-lg block">
                </div>
                <button type="button" onclick="clearGif()"
                        class="mt-1 text-y2k-violet/50 hover:text-y2k-violet transition font-sans text-xs">
                    ✕ Remove
                </button>
            </div>
        </div>

        {{-- Errors --}}
        <div id="chat-error"
             class="mb-2 p-2 rounded-y2k bg-red-500/20 border border-red-400/30 font-sans text-xs text-red-300 {{ $errors->any() ? '' : 'hidden' }}">
            {{ $errors->first() }}
        </div>

        <form id="chat-form" method="POST" action="{{ route('hub.chat.store', $matching->id) }}">
            @csrf
            <input type="hidden" name="gif_url" id="gif_url_input">

            {{-- Formatting toolbar --}}
            <div id="format-toolbar" class="flex items-center gap-1 mb-2">
                <button type="button" class="fmt-btn" data-before="**" data-after="**" data-placeholder="bold" title="Bold · Ctrl+B">
                    <strong style="font-weight:900;font-family:Georgia,serif;font-size:15px">B</strong>
                </button>
                <button type="button" class="fmt-btn" data-before="*" data-after="*" data-placeholder="italic" title="Italic · Ctrl+I">
                    <em style="font-style:italic;font-family:Georgia,serif;font-size:15px">I</em>
                </button>
                <button type="button" class="fmt-btn" data-before="~~" data-after="~~" data-placeholder="text" title="Strikethrough">
                    <span style="text-decoration:line-through;font-size:14px">S</span>
                </button>
                <button type="button" class="fmt-btn" data-before="`" data-after="`" data-placeholder="code" title="Inline code · Ctrl+E">
                    <span style="font-family:monospace;font-size:12px;letter-spacing:-0.02em">&lt;/&gt;</span>
                </button>
                <button type="button" class="fmt-btn" data-before="> " data-after="" data-placeholder="" title="Blockquote">
                    <span style="font-size:16px;line-height:1">❝</span>
                </button>
                <div class="fmt-sep"></div>
                <button type="button"
                        id="giphy-toggle-btn"
                        class="fmt-btn fmt-gif {{ filled(config('services.giphy.key')) ? '' : 'opacity-60 cursor-not-allowed' }}"
                        onclick="toggleGiphyPanel()"
                        title="{{ filled(config('services.giphy.key')) ? 'Add GIF' : (app()->isLocal() ? 'GIF search unavailable - set GIPHY_API_KEY in .env' : 'GIF search unavailable') }}"
                        aria-disabled="{{ filled(config('services.giphy.key')) ? 'false' : 'true' }}">
                    GIF
                </button>
            </div>

            {{-- Giphy search panel (animates open via CSS grid) --}}
            <div id="giphy-panel-wrap">
                <div id="giphy-panel-inner">
                    <div class="pt-0.5 pb-1">
                        <div class="p-3 rounded-xl border border-y2k-violet/30" style="background: linear-gradient(135deg, rgba(68,33,245,0.1), rgba(155,66,245,0.07))">
                            <div class="flex gap-2 mb-2.5">
                                <input type="text" id="giphy-search-input"
                                       placeholder="Search GIFs… or browse trending ✨"
                                       class="flex-1 bg-white/5 border border-y2k-violet/30 rounded-y2k text-y2k-violet font-sans text-sm px-3 py-1.5 focus:outline-none focus:border-y2k-pink/60 transition"
                                       onkeydown="if(event.key==='Enter'){event.preventDefault();searchGiphy();}">
                                <button type="button" onclick="searchGiphy()"
                                        class="px-4 py-1.5 font-subheader text-xs btn-gradient rounded-y2k shrink-0">
                                    Search
                                </button>
                            </div>
                            <div id="giphy-panel" class="grid grid-cols-3 gap-1.5">
                                <p class="col-span-3 font-sans text-y2k-violet/40 text-xs text-center py-4">Loading trending GIFs…</p>
                            </div>
                            <p class="text-[10px] font-sans text-y2k-violet/30 text-right mt-1.5">Powered by GIPHY</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Text input + send --}}
            <div class="flex gap-2">
                <textarea
                    id="message-body"
                    name="body"
                    rows="2"
                    placeholder="{{ __('ui.chat.message_ph') }}"
                    class="flex-1 bg-white/5 border border-y2k-violet/30 rounded-y2k text-y2k-violet font-sans text-sm px-4 py-2.5 focus:outline-none focus:border-y2k-pink/60 transition resize-none"
                    onkeydown="handleEnter(event)"
                >{{ old('body') }}</textarea>

                <button id="chat-submit-btn" type="submit"
                        class="shrink-0 px-5 py-2 btn-gradient font-subheader text-sm rounded-y2k self-end">
                    {{ __('ui.chat.send_btn') }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        scrollToBottom();
        bindAsyncChatSubmit();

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

    // Send on Ctrl+Enter or Cmd+Enter; formatting shortcuts
    function handleEnter(e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
            e.preventDefault();
            document.getElementById('chat-form').requestSubmit();
            return;
        }
        if ((e.ctrlKey || e.metaKey) && !e.shiftKey) {
            if (e.key === 'b' || e.key === 'B') { e.preventDefault(); wrapSelection('**', '**', 'bold'); return; }
            if (e.key === 'i' || e.key === 'I') { e.preventDefault(); wrapSelection('*',  '*',  'italic'); return; }
            if (e.key === 'e' || e.key === 'E') { e.preventDefault(); wrapSelection('`',  '`',  'code'); return; }
        }
    }

    // ────────────── MARKDOWN TOOLBAR ────────────────────────────
    function wrapSelection(before, after, placeholder) {
        const ta    = document.getElementById('message-body');
        const start = ta.selectionStart;
        const end   = ta.selectionEnd;
        let sel, selStart, selEnd;

        if (start !== end) {
            // Wrap the existing selection
            sel = ta.value.substring(start, end);
            ta.value = ta.value.substring(0, start) + before + sel + after + ta.value.substring(end);
            selStart = start + before.length;
            selEnd   = selStart + sel.length;
        } else {
            // No selection — try to grab the current word under cursor
            const text = ta.value;
            let wStart = start, wEnd = start;
            while (wStart > 0 && /\S/.test(text[wStart - 1])) wStart--;
            while (wEnd < text.length && /\S/.test(text[wEnd])) wEnd++;

            if (wStart !== wEnd && !before.startsWith('> ')) {
                // Wrap the word the cursor is in
                sel = text.substring(wStart, wEnd);
                ta.value = text.substring(0, wStart) + before + sel + after + text.substring(wEnd);
                selStart = wStart + before.length;
                selEnd   = selStart + sel.length;
            } else {
                // Insert placeholder and select it so user can type right away
                const ph = placeholder || 'text';
                const ins = before + ph + after;
                ta.value = text.substring(0, start) + ins + text.substring(end);
                selStart = start + before.length;
                selEnd   = selStart + (ph ? ph.length : 0);
            }
        }

        ta.focus();
        ta.selectionStart = selStart;
        ta.selectionEnd   = selEnd;
        updateToolbarState();
    }

    function updateToolbarState() {
        const ta  = document.getElementById('message-body');
        const bar = document.getElementById('format-toolbar');
        const hint = document.getElementById('fmt-hint');
        if (!ta || !bar) return;
        const hasSel = ta.selectionStart !== ta.selectionEnd;
        bar.classList.toggle('has-selection', hasSel);
        if (hint) hint.classList.toggle('hidden', !hasSel);
    }

    // Wire up toolbar buttons
    document.querySelectorAll('.fmt-btn[data-before]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            wrapSelection(
                btn.dataset.before,
                btn.dataset.after || '',
                btn.dataset.placeholder || ''
            );
        });
    });

    // Track selection changes on the textarea
    const _ta = document.getElementById('message-body');
    if (_ta) {
        ['mouseup', 'keyup', 'selectionchange'].forEach(evt =>
            _ta.addEventListener(evt, updateToolbarState)
        );
    }

    // ────────────── GIPHY INTEGRATION ───────────────────────────
    const GIPHY_KEY    = @json(config('services.giphy.key'));
    const GIPHY_ENABLED = Boolean(GIPHY_KEY);
    const GIPHY_DISABLED_MESSAGE = @json(app()->isLocal()
        ? (app()->getLocale() === 'de'
            ? 'GIF-Suche ist nicht eingerichtet. Setze GIPHY_API_KEY in deiner .env.'
            : 'GIF search is not configured. Set GIPHY_API_KEY in your .env.')
        : (app()->getLocale() === 'de'
            ? 'GIF-Suche ist derzeit nicht verfuegbar.'
            : 'GIF search is currently unavailable.'));
    const GIPHY_TRENDING_URL = @json(route('hub.chat.giphy.trending'));
    const GIPHY_SEARCH_URL = @json(route('hub.chat.giphy.search'));
    let selectedGifUrl = null;

    let gifPanelOpen       = false;
    let gifTrendingLoaded  = false;

    function toggleGiphyPanel() {
        if (!GIPHY_ENABLED) {
            showComposerError(GIPHY_DISABLED_MESSAGE);
            return;
        }

        gifPanelOpen = !gifPanelOpen;
        const wrap = document.getElementById('giphy-panel-wrap');
        const btn  = document.getElementById('giphy-toggle-btn');
        wrap.classList.toggle('gif-open', gifPanelOpen);
        btn.classList.toggle('gif-open', gifPanelOpen);
        if (gifPanelOpen) {
            setTimeout(() => document.getElementById('giphy-search-input')?.focus(), 260);
            if (!gifTrendingLoaded) { gifTrendingLoaded = true; loadTrendingGifs(); }
        }
    }

    async function loadTrendingGifs() {
        if (!GIPHY_ENABLED) {
            return;
        }

        try {
            const data = await fetchGiphyResults(GIPHY_TRENDING_URL);
            renderGifs(data);
        } catch (err) {
            document.getElementById('giphy-panel').innerHTML =
                '<p class="col-span-3 font-sans text-y2k-violet/35 text-xs text-center py-4">Type to search ✨</p>';
            console.error(err);
        }
    }

    function renderGifs(data) {
        const panel = document.getElementById('giphy-panel');
        const gifs = (data || [])
            .map(gif => ({
                title: gif.title || 'GIF',
                thumb: gif.thumb_url || gif.images?.fixed_height_small?.url || gif.images?.preview_gif?.url,
                full: gif.full_url || gif.images?.fixed_height?.url || gif.images?.original?.url,
            }))
            .filter(gif => gif.thumb && gif.full);

        if (gifs.length === 0) {
            panel.innerHTML = '<p class="col-span-3 font-sans text-y2k-violet/40 text-xs text-center py-4">No GIFs found.</p>';
            return;
        }

        panel.innerHTML = '';
        gifs.forEach(gif => {
            const img   = document.createElement('img');
            img.src     = gif.thumb;
            img.alt     = gif.title;
            img.referrerPolicy = 'no-referrer';
            img.className = 'giphy-thumb w-full h-20 object-cover';
            img.onclick   = () => selectGif(gif.full, img);
            panel.appendChild(img);
        });
    }

    async function searchGiphy() {
        if (!GIPHY_ENABLED) {
            showComposerError(GIPHY_DISABLED_MESSAGE);
            return;
        }

        const q = document.getElementById('giphy-search-input').value.trim();
        if (!q) {
            loadTrendingGifs();
            return;
        }
        document.getElementById('giphy-panel').innerHTML =
            '<p class="col-span-3 font-sans text-y2k-violet/40 text-xs text-center py-4">Searching...</p>';
        try {
            const url = new URL(GIPHY_SEARCH_URL, window.location.origin);
            url.searchParams.set('q', q);
            const data = await fetchGiphyResults(url.toString());
            renderGifs(data);
        } catch (err) {
            document.getElementById('giphy-panel').innerHTML =
                '<p class="col-span-3 font-sans text-red-400/60 text-xs text-center py-4">Failed to load GIFs. Please try again.</p>';
            console.error(err);
        }
    }

    async function fetchGiphyResults(url) {
        const response = await fetch(url, {
            headers: {
                Accept: 'application/json',
            },
        });
        const payload = await response.json().catch(() => ({}));

        if (!response.ok) {
            throw new Error(payload.message || 'Failed to load GIFs. Please try again.');
        }

        return payload.data || [];
    }

    function selectGif(url, selectedThumb = null) {
        selectedGifUrl = url;
        document.getElementById('gif_url_input').value = url;
        document.getElementById('gif-preview-img').src = url;
        document.getElementById('gif-preview-container').classList.remove('hidden');
        document.querySelectorAll('.giphy-thumb.selected').forEach(el => el.classList.remove('selected'));
        selectedThumb?.classList.add('selected');
        // Close panel with animation
        gifPanelOpen = false;
        document.getElementById('giphy-panel-wrap').classList.remove('gif-open');
        document.getElementById('giphy-toggle-btn').classList.remove('gif-open');
    }

    function clearGif() {
        selectedGifUrl = null;
        document.getElementById('gif_url_input').value = '';
        document.getElementById('gif-preview-img').src = '';
        document.getElementById('gif-preview-container').classList.add('hidden');
        document.querySelectorAll('.giphy-thumb.selected').forEach(el => el.classList.remove('selected'));
    }

    // ────────────── AUTO-SCROLL ──────────────────────────────────
    function bindAsyncChatSubmit() {
        const form = document.getElementById('chat-form');
        if (!form) return;

        form.addEventListener('submit', async function (event) {
            event.preventDefault();

            const textarea = document.getElementById('message-body');
            const formData = new FormData(form);

            setSubmittingState(true);
            hideComposerError();

            try {
                const response = await window.axios.post(form.action, formData, {
                    headers: {
                        Accept: 'application/json',
                    },
                });

                appendOwnMessage(response.data.message);
                textarea.value = '';
                clearGif();
                updateToolbarState();
                scrollToBottom();
            } catch (error) {
                const message = error.response?.data?.errors?.body?.[0]
                    || error.response?.data?.message
                    || 'Message could not be sent. Please try again.';

                showComposerError(message);
            } finally {
                setSubmittingState(false);
                textarea.focus();
            }
        });
    }

    function setSubmittingState(isSubmitting) {
        const submitBtn = document.getElementById('chat-submit-btn');
        const textarea = document.getElementById('message-body');
        const gifButton = document.getElementById('giphy-toggle-btn');

        if (submitBtn) {
            submitBtn.disabled = isSubmitting;
            submitBtn.textContent = isSubmitting ? 'Sending...' : @json(__('ui.chat.send_btn'));
        }

        if (textarea) textarea.disabled = isSubmitting;
        if (gifButton) gifButton.disabled = isSubmitting || !GIPHY_ENABLED;
    }

    function hideComposerError() {
        const errorBox = document.getElementById('chat-error');
        if (!errorBox) return;

        errorBox.textContent = '';
        errorBox.classList.add('hidden');
    }

    function showComposerError(message) {
        const errorBox = document.getElementById('chat-error');
        if (!errorBox) return;

        errorBox.textContent = message;
        errorBox.classList.remove('hidden');
    }

    function appendOwnMessage(message) {
        if (!message) return;

        const messagesArea = document.getElementById('messages-area');
        if (!messagesArea) return;

        document.getElementById('empty-chat-state')?.remove();

        const wrapper = document.createElement('div');
        wrapper.className = 'flex items-end gap-2 msg-bubble flex-row-reverse';

        const avatar = document.createElement('div');
        avatar.className = 'w-7 h-7 rounded-full bg-linear-to-br from-y2k-pink to-y2k-violet flex items-center justify-center font-header text-white text-xs shrink-0 shadow';
        avatar.textContent = message.sender_initial || messagesArea.dataset.currentUserInitial || '?';

        const bubble = document.createElement('div');
        bubble.className = 'bubble-me px-4 py-2.5 max-w-[75%] shadow-md';

        if (message.gif_url) {
            const image = document.createElement('img');
            image.src = message.gif_url;
            image.alt = 'GIF';
            image.referrerPolicy = 'no-referrer';
            image.loading = 'lazy';
            image.className = 'max-w-55 rounded-lg block';
            bubble.appendChild(image);
        }

        if (message.body) {
            const body = document.createElement('div');
            body.className = 'md-content font-sans text-sm leading-relaxed rendered-msg';
            body.setAttribute('data-raw', message.body);
            bubble.appendChild(body);
            window.ChatMarkdown?.renderElement(body);
        }

        const meta = document.createElement('div');
        meta.className = 'text-[10px] mt-1 text-white/50 text-right';
        meta.textContent = message.created_time || '';
        bubble.appendChild(meta);

        wrapper.appendChild(avatar);
        wrapper.appendChild(bubble);
        messagesArea.appendChild(wrapper);
    }

    @if(session('scrollToBottom'))
    window.addEventListener('load', scrollToBottom);
    @endif
</script>
@endpush
