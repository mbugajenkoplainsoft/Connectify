@extends('layouts.app')

@section('title', 'Interests • '.config('app.name'))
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
        ← Back to Profile
    </a>

    {{-- Header --}}
    <div class="text-center mb-10 animate-fade-in">
        <h1 class="text-4xl font-header text-y2k drop-shadow-lg">INTERESTS</h1>
        <p class="mt-2 font-subheader text-y2k-pink text-base">Pick up to 15 things that make you, you</p>
    </div>

    {{-- Status --}}
    @if(session('status') === 'interests-saved')
        <div class="mb-6 p-4 card-y2k border-green-400/50 animate-fade-in" role="alert">
            <p class="font-subheader text-green-700">Interests saved!</p>
        </div>
    @endif

    @php
        $selectedIds = $profile->interest_tags->pluck('id')->toArray();
    @endphp

    <form action="{{ route('hub.profile.interests.save') }}" method="POST"
          x-data="interestPicker({{ json_encode($selectedIds) }})">
        @csrf

        {{-- Counter + Submit --}}
        <div class="flex items-center justify-between mb-6 animate-fade-in">
            <p class="font-subheader text-y2k-violet text-sm">
                <span x-text="selected.length" class="text-y2k font-header text-lg"></span>
                <span class="text-y2k-violet/60"> / 15 selected</span>
            </p>
            <button type="submit"
                    class="btn-gradient py-2 px-6 text-sm"
                    :disabled="selected.length === 0">
                Save Interests
            </button>
        </div>

        {{-- Over-limit warning --}}
        <div x-show="selected.length >= 15"
             class="mb-4 p-3 card-y2k border-amber-400/50 animate-fade-in">
            <p class="font-subheader text-amber-700 text-sm">Maximum of 15 interests reached</p>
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

        {{-- Uncategorised tags --}}
        @php
            $uncategorised = $categories->flatMap(fn($c) => []); // populated below
        @endphp
        {{-- Bottom sticky save button for long pages --}}
        <div class="sticky bottom-6 mt-6 flex justify-center animate-fade-in">
            <button type="submit"
                    class="btn-gradient py-3 px-10 text-base shadow-xl"
                    :disabled="selected.length === 0">
                <span x-text="'Save ' + selected.length + ' Interest' + (selected.length !== 1 ? 's' : '')"></span>
            </button>
        </div>

    </form>

</div>
@endsection

@push('scripts')
<script>
function interestPicker(initial) {
    return {
        selected: initial,

        isSelected(id) {
            return this.selected.includes(id);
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
