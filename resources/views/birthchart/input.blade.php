@extends('layouts.app')

@section('content')
<div class="min-h-screen py-12 px-4 sm:px-6 lg:px-8 bg-y2k-gradient">
    <div class="max-w-2xl mx-auto">
        <div class="text-center mb-10">
            <h1 class="text-4xl font-header text-y2k">✨ Your Birth Chart</h1>
            <p class="mt-2 font-sans text-y2k-pink">Enter your birth details to unlock your cosmic blueprint</p>
        </div>

        @if(session('error'))
            <div class="mb-6 p-4 bg-red-100 border border-red-300 rounded-lg text-red-700" role="alert">
                {{ session('error') }}
            </div>
        @endif

        <form action="{{ route('birthchart.generate') }}" 
              method="POST" 
              class="bg-y2k-blue/10 rounded-2xl shadow-y2k-glow p-8 space-y-6"
              id="birthchart-form">
            @csrf
            
            <!-- Birth Date -->
            <div>
                <label for="birthdate" class="block text-sm font-medium text-y2k mb-2">
                    Birth Date *
                </label>
                <input type="date" 
                       id="birthdate" 
                       name="birthdate" 
                       value="{{ old('birthdate') }}"
                       required
                       max="{{ date('Y-m-d', strtotime('-1 day')) }}"
                       class="w-full px-4 py-3 border border-y2k rounded-lg focus:ring-2 focus:ring-y2k focus:border-y2k transition @error('birthdate') border-red-500 @enderror">
                @error('birthdate')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Birth Time -->
            <div>
                <label for="birthtime" class="block text-sm font-medium text-y2k mb-2">
                    Birth Time * (24h format)
                </label>
                <input type="time" 
                       id="birthtime" 
                       name="birthtime" 
                       value="{{ old('birthtime') }}"
                       required
                       class="w-full px-4 py-3 border border-y2k rounded-lg focus:ring-2 focus:ring-y2k focus:border-y2k transition @error('birthtime') border-red-500 @enderror">
                @error('birthtime')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
                <p class="mt-1 text-xs text-y2k-violet">Accuracy within 4 minutes affects house positions</p>
            </div>

            <!-- Birth Place -->
            <div>
                <label for="birthplace" class="block text-sm font-medium text-y2k mb-2">
                    Birth Place *
                </label>
                <input type="text" 
                       id="birthplace" 
                       name="birthplace" 
                       value="{{ old('birthplace') }}"
                       placeholder="e.g., Vienna, Austria"
                       required
                       class="w-full px-4 py-3 border border-y2k rounded-lg focus:ring-2 focus:ring-y2k focus:border-y2k transition @error('birthplace') border-red-500 @enderror">
                <p class="mt-1 text-xs text-y2k-violet">City and country for accurate coordinates</p>
                @error('birthplace')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Timezone (optional) -->
            <div>
                <label for="timezone" class="block text-sm font-medium text-y2k mb-2">
                    Timezone <span class="text-y2k-violet">(optional)</span>
                </label>
                <select id="timezone" name="timezone" 
                        class="w-full px-4 py-3 border border-y2k rounded-lg focus:ring-2 focus:ring-y2k focus:border-y2k transition">
                    <option value="">Auto-detect from location</option>
                    @foreach(timezone_identifiers_list() as $tz)
                        <option value="{{ $tz }}" {{ old('timezone') == $tz ? 'selected' : '' }}>
                            {{ $tz }}
                        </option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-y2k-violet">Leave empty to auto-detect based on birth place</p>
            </div>

            <!-- Submit Button -->
            <div class="pt-4">
                <button type="submit" 
                        id="submit-btn"
                        class="w-full bg-y2k text-white font-header py-4 px-6 rounded-xl hover:bg-y2k-pink focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-y2k transition-all transform hover:scale-[1.02] shadow-y2k-glow disabled:opacity-50 disabled:cursor-not-allowed">
                    <span id="btn-text">✨ Generate My Birth Chart</span>
                    <span id="btn-loading" class="hidden">⏳ Generating...</span>
                </button>
                <p class="mt-3 text-center text-xs text-y2k-violet">
                    Results open in new tab • Your data is processed securely and not stored
                </p>
            </div>
        </form>

        <!-- Privacy Notice -->
        <div class="mt-8 text-center text-xs text-y2k-blue">
            <p>🔒 Your birth data is sent directly to the astrology API and never stored on our servers.</p>
        </div>
    </div>
</div>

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

// Auto-fill timezone based on browser if user hasn't selected one
document.addEventListener('DOMContentLoaded', function() {
    const timezoneSelect = document.getElementById('timezone');
    if (timezoneSelect && !timezoneSelect.value && Intl.DateTimeFormat().resolvedOptions().timeZone) {
        const browserTz = Intl.DateTimeFormat().resolvedOptions().timeZone;
        // Only auto-select if it exists in the options
        if ([...timezoneSelect.options].some(opt => opt.value === browserTz)) {
            timezoneSelect.value = browserTz;
        }
    }
});
</script>
@endpush
@endsection