@extends('layouts.app')

@section('title', __('ui.admin_interests.title') . ' • ' . __('ui.admin.title') . ' • ' . config('app.name'))
@section('body-classes', 'relative')
@section('wrapper-classes', 'min-h-screen py-12 px-4 sm:px-6 lg:px-8 relative overflow-hidden')

@section('content')
<div class="max-w-4xl mx-auto relative z-10" x-data="{ tab: '{{ $pendingTags->count() > 0 ? 'pending' : 'categories' }}' }">

    @include('partials.back-link', [
        'href' => route('hub.admin.index'),
        'label' => __('ui.admin.back_to_admin_panel'),
    ])

    {{-- Header --}}
    <div class="text-center mb-8 animate-fade-in">
        <h1 class="text-4xl font-header text-y2k drop-shadow-lg">{{ __('ui.admin_interests.title') }}</h1>
        <p class="mt-2 font-subheader text-y2k-pink text-base">{{ __('ui.admin_interests.subtitle') }}</p>
    </div>

    {{-- Flash messages --}}
    @if(session('status'))
        <div class="mb-6 p-4 card-y2k border-green-400/50 animate-fade-in">
            <p class="font-subheader text-green-700 text-sm">
                @switch(session('status'))
                    @case('category-created')   ✅ {{ __('ui.admin_interests.status_category_created') }} @break
                    @case('category-updated')   ✅ {{ __('ui.admin_interests.status_category_updated') }} @break
                    @case('category-deleted')   🗑️ {{ __('ui.admin_interests.status_category_deleted') }} @break
                    @case('tag-created')        ✅ {{ __('ui.admin_interests.status_tag_created') }} @break
                    @case('tags-bulk-created')  ✅ {{ __('ui.admin_interests.status_tags_bulk_created', ['count' => session('tag_count')]) }} @break
                    @case('tag-updated')        ✅ {{ __('ui.admin_interests.status_tag_updated') }} @break
                    @case('tag-deleted')        🗑️ {{ __('ui.admin_interests.status_tag_deleted') }} @break
                    @case('tag-approved')       ✅ {{ __('ui.admin_interests.status_tag_approved') }} @break
                    @case('tag-disapproved')    ⏳ {{ __('ui.admin_interests.status_tag_disapproved') }} @break
                    @default {{ session('status') }}
                @endswitch
            </p>
        </div>
    @endif

    {{-- Tabs --}}
    <div class="flex gap-1 mb-6 p-1 bg-white/30 rounded-y2k border border-y2k-violet/10 animate-fade-in" style="animation-delay:50ms">
        <button @click="tab = 'pending'"
                :class="tab === 'pending' ? 'bg-y2k-pink text-white shadow' : 'text-y2k-violet/70 hover:bg-white/40'"
                class="relative flex-1 py-2 px-4 text-sm font-subheader rounded-y2k transition">
            ⏳ {{ __('ui.admin_interests.tab_pending') }}
            @if($pendingTags->count() > 0)
                <span class="absolute -top-1.5 -right-1.5 w-5 h-5 bg-y2k-pink border-2 border-white rounded-full text-white text-xs flex items-center justify-center font-header">
                    {{ $pendingTags->count() }}
                </span>
            @endif
        </button>
        <button @click="tab = 'categories'"
                :class="tab === 'categories' ? 'bg-y2k text-white shadow' : 'text-y2k-violet/70 hover:bg-white/40'"
                class="flex-1 py-2 px-4 text-sm font-subheader rounded-y2k transition">
            📁 {{ __('ui.admin_interests.tab_categories') }}
        </button>
        <button @click="tab = 'tags'"
                :class="tab === 'tags' ? 'bg-y2k-violet text-white shadow' : 'text-y2k-violet/70 hover:bg-white/40'"
                class="flex-1 py-2 px-4 text-sm font-subheader rounded-y2k transition">
            🏷️ {{ __('ui.admin_interests.tab_tags') }}
        </button>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- PENDING TAGS TAB --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <div x-show="tab === 'pending'" x-transition>
        @if($pendingTags->isEmpty())
            <div class="card-y2k text-center py-16">
                <p class="text-4xl mb-3">✅</p>
                <p class="font-subheader text-y2k-violet/50">{{ __('ui.admin_interests.pending_empty') }}</p>
            </div>
        @else
            <div class="space-y-3">
                @foreach($pendingTags as $tag)
                    <div class="card-y2k flex flex-col sm:flex-row sm:items-center gap-4">
                        <div class="flex-1 min-w-0">
                            <p class="font-subheader text-y2k text-sm">{{ $tag->localized_name }}</p>
                            @if($tag->localized_definition)
                                <p class="font-sans text-y2k-violet/60 text-xs mt-0.5">{{ $tag->localized_definition }}</p>
                            @endif
                            <div class="flex flex-wrap gap-2 mt-1">
                                @if($tag->interest_category)
                                    <span class="px-2 py-0.5 bg-y2k/10 border border-y2k/20 rounded-y2k-full text-xs font-sans text-y2k">
                                        {{ $tag->interest_category->localized_name }}
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 bg-gray-100 border border-gray-200 rounded-y2k-full text-xs font-sans text-gray-400">{{ __('ui.admin_interests.no_category') }}</span>
                                @endif
                                @if($tag->creator)
                                    <span class="px-2 py-0.5 bg-y2k-violet/10 border border-y2k-violet/20 rounded-y2k-full text-xs font-sans text-y2k-violet/70">
                                        {{ __('ui.admin_interests.by_user', ['name' => trim($tag->creator->fname . ' ' . ($tag->creator->lname ?? ''))]) }}
                                    </span>
                                @endif
                                <span class="px-2 py-0.5 bg-amber-50 border border-amber-200 rounded-y2k-full text-xs font-sans text-amber-600">
                                    {{ $tag->created_at->diffForHumans() }}
                                </span>
                            </div>
                        </div>
                        <div class="flex gap-2 shrink-0">
                            <form action="{{ route('hub.admin.interests.tags.approve', $tag) }}" method="POST">
                                @csrf
                                <button type="submit"
                                        class="px-4 py-1.5 text-xs font-subheader text-white bg-green-500 rounded-y2k hover:bg-green-600 transition">
                                    ✅ {{ __('ui.admin_interests.approve_btn') }}
                                </button>
                            </form>
                            <form action="{{ route('hub.admin.interests.tags.delete', $tag) }}" method="POST"
                                  x-data="{ confirming: false }">
                                @csrf @method('DELETE')
                                <button type="button" x-show="!confirming" @click="confirming = true"
                                        class="px-4 py-1.5 text-xs font-subheader text-red-500 border border-red-300 rounded-y2k hover:bg-red-50 transition">
                                    🗑️ {{ __('ui.admin_interests.reject_btn') }}
                                </button>
                                <div x-show="confirming" class="flex items-center gap-1">
                                    <span class="text-xs text-red-500 font-sans">{{ __('ui.admin_interests.confirm_sure') }}</span>
                                    <button type="submit"
                                            class="px-2 py-1 text-xs font-subheader text-white bg-red-500 rounded-y2k hover:bg-red-600 transition">{{ __('ui.admin_interests.confirm_yes') }}</button>
                                    <button type="button" @click="confirming = false"
                                            class="px-2 py-1 text-xs font-subheader text-y2k-violet/60 border border-y2k-violet/20 rounded-y2k hover:bg-white/40 transition">{{ __('ui.admin_interests.confirm_no') }}</button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- CATEGORIES TAB --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <div x-show="tab === 'categories'" x-transition>

        {{-- Add category form --}}
        <div class="card-y2k mb-5 animate-fade-in">
            <p class="font-subheader text-y2k text-sm mb-3">{{ __('ui.admin_interests.new_category_title') }}</p>
            <form action="{{ route('hub.admin.interests.categories.store') }}" method="POST"
                  class="flex flex-col sm:flex-row gap-3">
                @csrf
                <input type="text" name="name" placeholder="{{ __('ui.admin_interests.category_name_placeholder') }}" required maxlength="100"
                       class="flex-1 px-4 py-2.5 font-sans text-sm bg-white/70 border border-y2k-violet/30 rounded-y2k focus:outline-none focus:border-y2k-violet/60">
                <input type="text" name="definition" placeholder="{{ __('ui.admin_interests.category_definition_placeholder') }}" maxlength="100"
                       class="flex-1 px-4 py-2.5 font-sans text-sm bg-white/70 border border-y2k-violet/30 rounded-y2k focus:outline-none focus:border-y2k-violet/60">
                <button type="submit" class="btn-gradient px-5 py-2.5 text-sm shrink-0">
                    {{ __('ui.admin_interests.create_btn') }}
                </button>
            </form>
        </div>

        {{-- Category list --}}
        <div class="space-y-2">
            @forelse($categories as $category)
                <div class="card-y2k animate-fade-in"
                     x-data="{ editing: false, name: @js($category->name), definition: @js($category->definition ?? '') }"
                     style="animation-delay: {{ $loop->index * 30 }}ms">

                    {{-- View mode --}}
                    <div x-show="!editing" class="flex items-center gap-3">
                        <div class="flex-1 min-w-0">
                            <p class="font-subheader text-y2k text-sm">{{ $category->localized_name }}</p>
                            @if($category->localized_definition)
                                <p class="font-sans text-y2k-violet/60 text-xs">{{ $category->localized_definition }}</p>
                            @endif
                            <p class="font-sans text-y2k-violet/40 text-xs mt-0.5">{{ __('ui.admin_interests.tags_count', ['count' => $category->interest_tags->count()]) }}</p>
                        </div>
                        <div class="flex gap-2 shrink-0">
                            <button @click="editing = true"
                                    class="px-3 py-1.5 text-xs font-subheader text-y2k border border-y2k/40 rounded-y2k hover:bg-y2k/10 transition">
                                ✏️ {{ __('ui.admin_interests.edit_btn') }}
                            </button>
                            <form action="{{ route('hub.admin.interests.categories.delete', $category) }}" method="POST"
                                  x-data="{ confirming: false }">
                                @csrf @method('DELETE')
                                <button type="button" x-show="!confirming" @click="confirming = true"
                                        class="px-3 py-1.5 text-xs font-subheader text-red-500 border border-red-300 rounded-y2k hover:bg-red-50 transition">
                                    🗑️
                                </button>
                                <div x-show="confirming" class="flex items-center gap-1">
                                    <span class="text-xs text-red-500 font-sans">{{ __('ui.admin_interests.delete_confirm') }}</span>
                                    <button type="submit"
                                            class="px-2 py-1 text-xs font-subheader text-white bg-red-500 rounded-y2k hover:bg-red-600 transition">{{ __('ui.admin_interests.confirm_yes') }}</button>
                                    <button type="button" @click="confirming = false"
                                            class="px-2 py-1 text-xs font-subheader text-y2k-violet/60 border border-y2k-violet/20 rounded-y2k hover:bg-white/40 transition">{{ __('ui.admin_interests.confirm_no') }}</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    {{-- Edit mode --}}
                    <div x-show="editing">
                        <form action="{{ route('hub.admin.interests.categories.update', $category) }}" method="POST"
                              class="flex flex-col sm:flex-row gap-3">
                            @csrf @method('PATCH')
                            <input type="text" name="name" x-model="name" required maxlength="100"
                                   class="flex-1 px-3 py-2 font-sans text-sm bg-white/70 border border-y2k/40 rounded-y2k focus:outline-none focus:border-y2k">
                            <input type="text" name="definition" x-model="definition" maxlength="100"
                                   placeholder="{{ __('ui.admin_interests.category_definition_placeholder') }}"
                                   class="flex-1 px-3 py-2 font-sans text-sm bg-white/70 border border-y2k/40 rounded-y2k focus:outline-none focus:border-y2k">
                            <div class="flex gap-2 shrink-0">
                                <button type="submit"
                                        class="px-4 py-2 text-xs font-subheader text-white bg-y2k rounded-y2k hover:bg-y2k/90 transition">
                                    {{ __('ui.admin_interests.save_btn') }}
                                </button>
                                <button type="button" @click="editing = false; name = @js($category->name); definition = @js($category->definition ?? '')"
                                        class="px-3 py-2 text-xs font-subheader text-y2k-violet/60 border border-y2k-violet/20 rounded-y2k hover:bg-white/40 transition">
                                    {{ __('ui.admin_interests.cancel_btn') }}
                                </button>
                            </div>
                        </form>
                    </div>

                </div>
            @empty
                <div class="card-y2k text-center py-10">
                    <p class="font-subheader text-y2k-violet/50 text-sm">{{ __('ui.admin_interests.categories_empty') }}</p>
                </div>
            @endforelse
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- TAGS TAB --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <div x-show="tab === 'tags'" x-transition>

        {{-- Add tag form (bulk) --}}
        <div class="card-y2k mb-5 animate-fade-in"
             x-data="{
                 rows: [{ name: '', definition: '', category_id: '' }],
                 addRow() { this.rows.push({ name: '', definition: '', category_id: '' }) },
                 removeRow(i) { this.rows.splice(i, 1) }
             }">
            <p class="font-subheader text-y2k-violet text-sm mb-3">{{ __('ui.admin_interests.new_official_tag_title') }}</p>
            <form action="{{ route('hub.admin.interests.tags.bulk') }}" method="POST" class="space-y-2">
                @csrf
                <template x-for="(row, i) in rows" :key="i">
                    <div class="flex flex-col sm:flex-row gap-2 items-start sm:items-center">
                        <input type="text" :name="'tags[' + i + '][name]'" x-model="row.name"
                               placeholder="{{ __('ui.admin_interests.tag_name_placeholder') }}" required maxlength="100"
                               class="flex-1 px-4 py-2.5 font-sans text-sm bg-white/70 border border-y2k-violet/30 rounded-y2k focus:outline-none focus:border-y2k-violet/60 min-w-32">
                        <input type="text" :name="'tags[' + i + '][definition]'" x-model="row.definition"
                               placeholder="{{ __('ui.admin_interests.tag_definition_placeholder') }}" maxlength="100"
                               class="flex-1 px-4 py-2.5 font-sans text-sm bg-white/70 border border-y2k-violet/30 rounded-y2k focus:outline-none focus:border-y2k-violet/60 min-w-32">
                        <select :name="'tags[' + i + '][category_id]'" x-model="row.category_id"
                                class="px-4 py-2.5 font-sans text-sm bg-white/70 border border-y2k-violet/30 rounded-y2k focus:outline-none focus:border-y2k-violet/60">
                            <option value="">{{ __('ui.admin_interests.no_category_option') }}</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->localized_name }}</option>
                            @endforeach
                        </select>
                        <button type="button" x-show="rows.length > 1" @click="removeRow(i)"
                                class="px-3 py-2.5 text-sm font-subheader text-red-400 border border-red-200 rounded-y2k hover:bg-red-50 transition shrink-0">
                            −
                        </button>
                    </div>
                </template>
                <div class="flex items-center gap-3 pt-1">
                    <button type="button" @click="addRow()"
                            class="px-4 py-2 text-sm font-subheader text-y2k-violet border border-y2k-violet/40 rounded-y2k hover:bg-y2k-violet/10 transition">
                        {{ __('ui.admin_interests.add_row_btn') }}
                    </button>
                    <button type="submit" class="btn-gradient px-5 py-2.5 text-sm shrink-0">
                        {{ __('ui.admin_interests.create_action_prefix') }}
                        <span x-text="rows.length > 1 ? rows.length + ' ' + @js(__('ui.admin_interests.create_action_plural')) : @js(__('ui.admin_interests.create_action_single'))"></span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Tags by category --}}
        @forelse($categories as $category)
            @if($category->interest_tags->where('approval_status', 1)->count())
                <div class="card-y2k mb-4 animate-fade-in">
                    <h3 class="font-subheader text-y2k text-sm mb-3 pb-2 border-b border-y2k-violet/10">
                        📁 {{ $category->localized_name }}
                        <span class="font-sans text-y2k-violet/40 text-xs ml-1">({{ $category->interest_tags->where('approval_status', 1)->count() }})</span>
                    </h3>
                    <div class="space-y-2">
                        @foreach($category->interest_tags->where('approval_status', 1) as $tag)
                            <div x-data="{ editing: false, tname: @js($tag->name), tdef: @js($tag->definition ?? ''), tcatid: @js($tag->category_id) }"
                                 class="flex items-center gap-3">
                                <div x-show="!editing" class="flex items-center gap-3 flex-1 min-w-0">
                                    <div class="flex-1 min-w-0">
                                        <span class="font-sans text-y2k-violet text-sm">{{ $tag->localized_name }}</span>
                                        @if($tag->localized_definition)
                                            <span class="font-sans text-y2k-violet/40 text-xs ml-2">— {{ $tag->localized_definition }}</span>
                                        @endif
                                    </div>
                                    <div class="flex gap-1 shrink-0">
                                        <button @click="editing = true"
                                                class="px-2 py-1 text-xs font-subheader text-y2k-violet/60 border border-y2k-violet/20 rounded-y2k hover:bg-white/40 transition">✏️</button>
                                        <form action="{{ route('hub.admin.interests.tags.disapprove', $tag) }}" method="POST">
                                            @csrf
                                            <button type="submit"
                                                    class="px-2 py-1 text-xs font-subheader text-amber-600 border border-amber-300 rounded-y2k hover:bg-amber-50 transition"
                                                    title="{{ __('ui.admin_interests.move_to_pending_title') }}">⏳</button>
                                        </form>
                                        <form action="{{ route('hub.admin.interests.tags.delete', $tag) }}" method="POST"
                                              x-data="{ confirming: false }">
                                            @csrf @method('DELETE')
                                            <button type="button" x-show="!confirming" @click="confirming = true"
                                                    class="px-2 py-1 text-xs font-subheader text-red-500 border border-red-300 rounded-y2k hover:bg-red-50 transition">🗑️</button>
                                            <div x-show="confirming" class="flex items-center gap-1">
                                                <button type="submit" class="px-2 py-1 text-xs text-white bg-red-500 rounded-y2k font-subheader">{{ __('ui.admin_interests.delete_short') }}</button>
                                                <button type="button" @click="confirming = false" class="px-2 py-1 text-xs border border-y2k-violet/20 rounded-y2k font-subheader text-y2k-violet/60">✕</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                                <div x-show="editing" class="flex flex-col sm:flex-row gap-2 flex-1">
                                    <form action="{{ route('hub.admin.interests.tags.update', $tag) }}" method="POST"
                                          class="flex flex-wrap gap-2 flex-1">
                                        @csrf @method('PATCH')
                                        <input type="text" name="name" x-model="tname" required maxlength="100"
                                               class="flex-1 px-2 py-1.5 font-sans text-sm bg-white/70 border border-y2k-violet/30 rounded-y2k focus:outline-none min-w-24">
                                        <input type="text" name="definition" x-model="tdef" maxlength="100" placeholder="{{ __('ui.admin_interests.description_placeholder') }}"
                                               class="flex-1 px-2 py-1.5 font-sans text-sm bg-white/70 border border-y2k-violet/30 rounded-y2k focus:outline-none min-w-24">
                                        <select name="category_id"
                                                class="px-2 py-1.5 font-sans text-sm bg-white/70 border border-y2k-violet/30 rounded-y2k focus:outline-none">
                                            <option value="">{{ __('ui.admin_interests.no_category_option') }}</option>
                                            @foreach($categories as $cat)
                                                <option value="{{ $cat->id }}" {{ $tag->category_id == $cat->id ? 'selected' : '' }}>{{ $cat->localized_name }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="px-3 py-1.5 text-xs font-subheader text-white bg-y2k-violet rounded-y2k hover:bg-y2k-violet/90 transition">{{ __('ui.admin_interests.save_btn') }}</button>
                                        <button type="button" @click="editing = false" class="px-2 py-1.5 text-xs font-subheader text-y2k-violet/60 border border-y2k-violet/20 rounded-y2k hover:bg-white/40 transition">✕</button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @empty
            <div class="card-y2k text-center py-10">
                <p class="font-subheader text-y2k-violet/50 text-sm">{{ __('ui.admin_interests.approved_tags_empty') }}</p>
            </div>
        @endforelse

        {{-- Uncategorised approved tags --}}
        @php
            $uncatTagsApproved = $categories->flatMap(fn($c) => $c->interest_tags)->filter(fn($t) => $t->approval_status === 1 && $t->category_id === null);
        @endphp
        @if($uncatTagsApproved->count())
            <div class="card-y2k mb-4 animate-fade-in">
                <h3 class="font-subheader text-y2k-violet/60 text-sm mb-3 pb-2 border-b border-y2k-violet/10">
                    {{ __('ui.admin_interests.uncategorized_title', ['count' => $uncatTagsApproved->count()]) }}
                </h3>
                <div class="space-y-2">
                    @foreach($uncatTagsApproved as $tag)
                        <div x-data="{ editing: false }" class="flex items-center gap-3">
                            <span class="font-sans text-y2k-violet text-sm flex-1">{{ $tag->localized_name }}</span>
                            <div class="flex gap-1">
                                <form action="{{ route('hub.admin.interests.tags.delete', $tag) }}" method="POST" x-data="{ confirming: false }">
                                    @csrf @method('DELETE')
                                    <button type="button" x-show="!confirming" @click="confirming = true"
                                            class="px-2 py-1 text-xs font-subheader text-red-500 border border-red-300 rounded-y2k hover:bg-red-50 transition">🗑️</button>
                                    <div x-show="confirming" class="flex items-center gap-1">
                                        <button type="submit" class="px-2 py-1 text-xs text-white bg-red-500 rounded-y2k font-subheader">{{ __('ui.admin_interests.delete_short') }}</button>
                                        <button type="button" @click="confirming = false" class="px-2 py-1 text-xs border border-y2k-violet/20 rounded-y2k font-subheader text-y2k-violet/60">✕</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

    </div>

</div>
@endsection
