@extends('layouts.app')

@section('title','Enter Your Birth Details • '.config('app.name'))
@push('head')
    <meta name="description" content="Enter your birth details to generate your personal birth chart and deepen your compatibility insights on Connectify.">
@endpush

@section('body-classes','relative')
@section('wrapper-classes','min-h-screen py-12 px-4 sm:px-6 lg:px-8 relative overflow-hidden')

@section('content')
    <div class="max-w-2xl mx-auto relative z-10">
        <div class="text-center mb-10 animate-fade-in">
            <h1 class="text-5xl font-header text-y2k drop-shadow-lg mb-2">✨ Your Birth Chart</h1>
            <p class="mt-2 font-subheader text-y2k-pink text-lg">Enter your birth details to generate your birth chart</p>
        </div>

        @if(session('error'))
            <div class="mb-6 p-4 card-y2k border-red-400/50 animate-shake" role="alert">
                <p class="font-subheader text-red-700">{{ session('error') }}</p>
            </div>
        @endif

        <form action="{{ route('birthchart.generate') }}" 
              method="POST" 
              class="card-y2k space-y-6 animate-fade-in"
              style="animation-delay: 100ms"
              id="birthchart-form">
            @csrf
            
            <!-- Birth Date -->
            <div class="animate-fade-in" style="animation-delay: 200ms">
                <label for="birthdate" class="block text-sm font-subheader text-y2k-violet-dark mb-2 font-semibold">
                    Birth Date *
                </label>
                <input type="date" 
                       id="birthdate" 
                       name="birthdate" 
                       value="{{ old('birthdate') }}"
                       required
                       max="{{ date('Y-m-d', strtotime('-1 day')) }}"
                       class="input-y2k @error('birthdate') border-red-400 @enderror">
                @error('birthdate')
                    <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                @enderror
            </div>

            <!-- Birth Time -->
            <div class="animate-fade-in" style="animation-delay: 300ms">
                <label for="birthtime" class="block text-sm font-subheader text-y2k-violet-dark mb-2 font-semibold">
                    Birth Time * (24h format)
                </label>
                <input type="time" 
                       id="birthtime" 
                       name="birthtime" 
                       value="{{ old('birthtime') }}"
                       required
                       class="input-y2k @error('birthtime') border-red-400 @enderror">
                @error('birthtime')
                    <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                @enderror
                <p class="mt-1 text-xs text-y2k-violet-dark/70 font-sans">Accuracy within 4 minutes affects house positions</p>
            </div>

            <!-- Birth Place -->
            <div class="animate-fade-in" style="animation-delay: 400ms">
                <label for="birthplace" class="block text-sm font-subheader text-y2k-violet-dark mb-2 font-semibold">
                    Birth Place *
                </label>
                <input type="text" 
                       id="birthplace" 
                       name="birthplace" 
                       value="{{ old('birthplace') }}"
                       placeholder="e.g., Vienna, Austria"
                       required
                       class="input-y2k @error('birthplace') border-red-400 @enderror">
                <p class="mt-1 text-xs text-y2k-violet-dark/70 font-sans">City and country for accurate coordinates</p>
                @error('birthplace')
                    <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                @enderror
            </div>

            <!-- Timezone (optional) -->
            <div class="animate-fade-in" style="animation-delay: 500ms">
                <label for="timezone" class="block text-sm font-subheader text-y2k-violet-dark mb-2 font-semibold">
                    Timezone <span class="text-y2k-violet">(optional)</span>
                </label>
                <select id="timezone" name="timezone" 
                        class="input-y2k cursor-pointer">
                    <option value="">Auto-detect from location</option>
                    @foreach(timezone_identifiers_list() as $tz)
                        <option value="{{ $tz }}" {{ old('timezone') == $tz ? 'selected' : '' }}>
                            {{ $tz }}
                        </option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-y2k-violet-dark/70 font-sans">Leave empty to auto-detect based on birth place</p>
            </div>

            <!-- Submit Button -->
            <div class="pt-4 animate-fade-in" style="animation-delay: 600ms">
                <button type="submit" 
                        id="submit-btn"
                        class="btn-gradient w-full py-4 text-lg disabled:opacity-50 disabled:cursor-not-allowed">
                    <span id="btn-text" class="font-subheader">✨ Generate My Birth Chart</span>
                    <span id="btn-loading" class="hidden font-subheader">⏳ Generating...</span>
                </button>
                <p class="mt-3 text-center text-xs text-y2k-violet-dark/70 font-sans">
                    Results open in new tab • Your data is processed securely
                    @if(auth()->check()) • Chart saved to your profile @endif
                </p>
            </div>
        </form>

        <!-- Privacy Notice -->
        <div class="mt-8 text-center text-xs text-y2k-violet-dark/70 font-sans animate-fade-in" style="animation-delay: 700ms">
            @if(auth()->check())
                <p>🔒 Your birth chart will be saved to your profile for use in matching. Birth data is sent securely to the chart API.</p>
            @else
                <p>🔒 Your birth data is sent directly to the chart API and is not stored (sign in to save your chart to your profile).</p>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.getElementById('birthchart-form')?.addEventListener('submit', function(e) {
    const btn = document.getElementById('submit-btn');
    const btnText = document.getElementById('btn-text');
    const btnLoading = document.getElementById('btn-loading');
    
    if (btn && !btn.disabled) {
        btn.disabled = true;
        btnText?.classList.add('hidden');
        btnLoading?.classList.remove('hidden');
    }
});

document.addEventListener('DOMContentLoaded', function() {
    const timezoneSelect = document.getElementById('timezone');
    if (timezoneSelect && !timezoneSelect.value && Intl.DateTimeFormat().resolvedOptions().timeZone) {
        const browserTz = Intl.DateTimeFormat().resolvedOptions().timeZone;
        if ([...timezoneSelect.options].some(opt => opt.value === browserTz)) {
            timezoneSelect.value = browserTz;
        }
    }
});
</script>
@endpush