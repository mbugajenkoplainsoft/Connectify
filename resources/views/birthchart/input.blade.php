@extends('layouts.app')

@section('content')
<div class="min-h-screen py-12 px-4 sm:px-6 lg:px-8 bg-gradient-to-br from-indigo-50 to-purple-50">
    <div class="max-w-2xl mx-auto">
        <div class="text-center mb-10">
            <h1 class="text-4xl font-bold text-gray-900">✨ Your Birth Chart</h1>
            <p class="mt-2 text-gray-600">Enter your birth details to unlock your cosmic blueprint</p>
        </div>

        @if(session('error'))
            <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg text-red-700" role="alert">
                {{ session('error') }}
            </div>
        @endif

        <form action="{{ route('birthchart.generate') }}" 
              method="POST" 
              class="bg-white rounded-2xl shadow-xl p-8 space-y-6"
              id="birthchart-form">
            @csrf
            
            <!-- Birth Date -->
            <div>
                <label for="birthdate" class="block text-sm font-medium text-gray-700 mb-2">
                    Birth Date *
                </label>
                <input type="date" 
                       id="birthdate" 
                       name="birthdate" 
                       value="{{ old('birthdate') }}"
                       required
                       max="{{ date('Y-m-d', strtotime('-1 day')) }}"
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition @error('birthdate') border-red-500 @enderror">
                @error('birthdate')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Birth Time -->
            <div>
                <label for="birthtime" class="block text-sm font-medium text-gray-700 mb-2">
                    Birth Time * (24h format)
                </label>
                <input type="time" 
                       id="birthtime" 
                       name="birthtime" 
                       value="{{ old('birthtime') }}"
                       required
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition @error('birthtime') border-red-500 @enderror">
                @error('birthtime')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
                <p class="mt-1 text-xs text-gray-500">Accuracy within 4 minutes affects house positions</p>
            </div>

            <!-- Birth Place -->
            <div>
                <label for="birthplace" class="block text-sm font-medium text-gray-700 mb-2">
                    Birth Place *
                </label>
                <input type="text" 
                       id="birthplace" 
                       name="birthplace" 
                       value="{{ old('birthplace') }}"
                       placeholder="e.g., Vienna, Austria"
                       required
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition @error('birthplace') border-red-500 @enderror">
                <p class="mt-1 text-xs text-gray-500">City and country for accurate coordinates</p>
                @error('birthplace')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Timezone (optional) -->
            <div>
                <label for="timezone" class="block text-sm font-medium text-gray-700 mb-2">
                    Timezone <span class="text-gray-400">(optional)</span>
                </label>
                <select id="timezone" name="timezone" 
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                    <option value="">Auto-detect from location</option>
                    @foreach(timezone_identifiers_list() as $tz)
                        <option value="{{ $tz }}" {{ old('timezone') == $tz ? 'selected' : '' }}>
                            {{ $tz }}
                        </option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-gray-500">Leave empty to auto-detect based on birth place</p>
            </div>

            <!-- Submit Button -->
            <div class="pt-4">
                <button type="submit" 
                        id="submit-btn"
                        class="w-full bg-gradient-to-r from-indigo-600 to-purple-600 text-white font-semibold py-4 px-6 rounded-xl hover:from-indigo-700 hover:to-purple-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-all transform hover:scale-[1.02] shadow-lg disabled:opacity-50 disabled:cursor-not-allowed">
                    <span id="btn-text">✨ Generate My Birth Chart</span>
                    <span id="btn-loading" class="hidden">⏳ Generating...</span>
                </button>
                <p class="mt-3 text-center text-xs text-gray-500">
                    Results open in new tab • Your data is processed securely and not stored
                </p>
            </div>
        </form>

        <!-- Privacy Notice -->
        <div class="mt-8 text-center text-xs text-gray-400">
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