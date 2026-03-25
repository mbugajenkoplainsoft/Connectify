@extends('layouts.app')

@section('title', __('ui.interests.title') . ' • ' . config('app.name'))
@push('head')
    <meta name="description" content="Select your interests to find better matches on Connectify.">
@endpush

@section('body-classes', 'relative')
@section('wrapper-classes', 'min-h-screen py-10 px-4 sm:px-6 lg:px-8 relative overflow-hidden')

@section('content')
<div class="max-w-3xl mx-auto relative z-10">

    {{-- Back --}}
    <a href="{{ route('hub.profile.index') }}"
       class="inline-flex items-center gap-2 font-subheader text-y2k-violet/80 hover:text-y2k text-sm mb-8 transition-colors">
        {{ __('ui.common.back_to_profile') }}
    </a>

    {{-- Header --}}
    <div class="text-center mb-10 animate-fade-in">
        <h1 class="text-4xl font-header text-y2k drop-shadow-lg">{{ __('ui.interests.title') }}</h1>
        <p class="mt-2 font-subheader text-y2k-pink text-base">{{ __('ui.interests.subtitle') }}</p>
    </div>

    {{-- Status --}}
    @if(session('status') === 'interests-saved')
        <div class="mb-6 p-4 card-y2k border-green-400/50 animate-fade-in" role="alert">
            <p class="font-subheader text-green-700">{{ __('ui.interests.saved') }}</p>
        </div>
    @endif

    @if(session('status') === 'tag-suggested')
        <div class="mb-6 p-4 card-y2k border-y2k/40 animate-fade-in" role="alert">
            <p class="font-subheader text-y2k">✅ Tag suggestion submitted! It will appear once an admin approves it.</p>
        </div>
    @endif

    @php
        $selectedIds = $profile->interest_tags->pluck('id')->toArray();
    @endphp

    <div x-data="interestPicker({{ json_encode($selectedIds) }})">
    <form id="interests-form" action="{{ route('hub.profile.interests.save') }}" method="POST">
        @csrf

        {{-- Counter + Submit --}}
        <div class="flex items-center justify-between mb-6 animate-fade-in">
            <p class="font-subheader text-y2k-violet text-sm">
                <span x-text="selected.length" class="text-y2k font-header text-lg"></span>
                <span class="text-y2k-violet/60"> / 15 {{ __('ui.interests.subtitle') }}</span>
            </p>
            <button type="submit"
                    class="btn-gradient py-2 px-6 text-sm"
                    :disabled="selected.length === 0">
                {{ __('ui.interests.save_btn') }}
            </button>
        </div>

        {{-- Over-limit warning --}}
        <div x-show="selected.length >= 15"
             class="mb-4 p-3 card-y2k border-amber-400/50 animate-fade-in">
            <p class="font-subheader text-amber-700 text-sm">{{ __('ui.interests.limit_warning') }}</p>
        </div>

        {{-- Categories + Tags --}}
        @foreach($categories as $category)
            @if($category->interest_tags->count())
                <div class="card-y2k animate-fade-in mb-4" style="animation-delay: {{ $loop->index * 60 }}ms">
                    <h2 class="font-subheader text-y2k text-sm mb-3 border-b border-y2k-violet/10 pb-2">
                        {{ $category->name }}
                    </h2>
                    <div class="flex flex-wrap gap-2">
                        @foreach($category->interest_tags as $tag)
                            <label class="cursor-pointer select-none">
                                <input type="checkbox"
                                       name="interests[]"
                                       value="{{ $tag->id }}"
                                       class="sr-only"
                                       x-model="selected"
                                       :disabled="!isSelected({{ $tag->id }}) && selected.length >= 15"
                                       @change="clamp()">
                                <span :class="isSelected({{ $tag->id }})
                                          ? 'bg-y2k text-white border-y2k shadow-md scale-105'
                                          : 'bg-white/40 text-y2k-violet/80 border-y2k-violet/20 hover:border-y2k-violet/50 hover:bg-white/60'"
                                      class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-sans rounded-y2k-full border-2 transition-all duration-150 cursor-pointer"
                                      :class="!isSelected({{ $tag->id }}) && selected.length >= 15 ? 'opacity-40 cursor-not-allowed' : ''">
                                    <span x-show="isSelected({{ $tag->id }})" class="text-xs leading-none">✓</span>
                                    {{ $tag->name }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach

    </form>

        {{-- Uncategorised tags --}}
        @php
            $uncategorised = $categories->flatMap(fn($c) => []); // populated below
        @endphp
        {{-- Suggest a tag --}}
        <div class="card-y2k animate-fade-in mt-2 mb-2" x-data="{ open: false }"
             style="animation-delay: {{ $categories->count() * 60 }}ms">
            <button type="button" @click="open = !open"
                    class="w-full flex items-center justify-between font-subheader text-y2k-violet/70 text-sm hover:text-y2k transition">
                <span>{{ __('ui.interests.suggest_title') }}</span>
                <span x-text="open ? '▲' : '▼'" class="text-xs"></span>
            </button>
            <div x-show="open" x-transition class="mt-4 pt-4 border-t border-y2k-violet/10">
                <p class="font-sans text-y2k-violet/60 text-xs mb-3">
                    {{ __('ui.interests.suggest_hint') }}
                </p>
                <form action="{{ route('hub.profile.interests.suggest') }}" method="POST" class="space-y-3">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-subheader text-y2k-violet text-xs mb-1">Tag name <span class="text-red-400">*</span></label>
                            <input type="text" name="name" required maxlength="100"
                                   placeholder="e.g. Bouldering"
                                   class="w-full px-3 py-2 font-sans text-sm bg-white/70 border border-y2k-violet/30 rounded-y2k focus:outline-none focus:border-y2k-violet/60">
                        </div>
                        <div>
                            <label class="block font-subheader text-y2k-violet text-xs mb-1">Category <span class="text-red-400">*</span></label>
                            <select name="category_id" required
                                    class="w-full px-3 py-2 font-sans text-sm bg-white/70 border border-y2k-violet/30 rounded-y2k focus:outline-none focus:border-y2k-violet/60">
                                <option value="">Select a category</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block font-subheader text-y2k-violet text-xs mb-1">Short description (optional)</label>
                        <input type="text" name="definition" maxlength="100"
                               placeholder="A brief description of this tag"
                               class="w-full px-3 py-2 font-sans text-sm bg-white/70 border border-y2k-violet/30 rounded-y2k focus:outline-none focus:border-y2k-violet/60">
                    </div>
                    <div class="flex justify-end">
                        <button type="submit"
                                class="px-5 py-2 font-subheader text-sm text-white bg-y2k-violet rounded-y2k hover:bg-y2k-violet/90 transition">
                            {{ __('ui.interests.suggest_btn') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
        {{-- Bottom sticky save button for long pages --}}
        <div class="sticky bottom-6 mt-6 flex justify-center animate-fade-in">
            <button type="submit" form="interests-form"
                    class="btn-gradient py-3 px-10 text-base shadow-xl"
                    :disabled="selected.length === 0">
                <span x-text="'Save ' + selected.length + ' Interest' + (selected.length !== 1 ? 's' : '')"></span>
            </button>
        </div>

    </div>

</div>
@endsection

@push('scripts')
<script>
function interestPicker(initial) {
    return {
        selected: initial.map(String),

        isSelected(id) {
            return this.selected.includes(String(id));
        },

        clamp() {
            if (this.selected.length > 15) {
                this.selected = this.selected.slice(0, 15);
            }
        },
    };
}
</script>
@endpush
