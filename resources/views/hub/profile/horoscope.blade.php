@extends('layouts.app')

@section('title', 'Horoscope • '.config('app.name'))
@push('head')
    <meta name="description" content="Set your sun sign or generate your full birth chart.">
@endpush

@section('body-classes', 'relative')
@section('wrapper-classes', 'min-h-screen py-10 px-4 sm:px-6 lg:px-8 relative overflow-hidden')

@section('content')
<div class="max-w-2xl mx-auto relative z-10">

    {{-- Back --}}
    <a href="{{ route('hub.profile.index') }}"
       class="inline-flex items-center gap-2 font-subheader text-y2k-violet/80 hover:text-y2k text-sm mb-8 transition-colors">
        ← Back to Profile
    </a>

    {{-- Header --}}
    <div class="text-center mb-10 animate-fade-in">
        <h1 class="text-4xl font-header text-y2k drop-shadow-lg">HOROSCOPE</h1>
        <p class="mt-2 font-subheader text-y2k-pink text-base">Your sun sign and birth chart</p>
    </div>

    {{-- Success --}}
    @if(session('status') === 'horoscope-saved')
        <div class="mb-6 p-4 card-y2k border-green-400/50 animate-fade-in" role="alert">
            <p class="font-subheader text-green-700">Sun sign saved!</p>
        </div>
    @endif

    {{-- Current sign display --}}
    @if($profile->horoscope?->horoscope_sign)
        @php
            $signEmojis = [
                'Aries'=>'♈','Taurus'=>'♉','Gemini'=>'♊','Cancer'=>'♋',
                'Leo'=>'♌','Virgo'=>'♍','Libra'=>'♎','Scorpio'=>'♏',
                'Sagittarius'=>'♐','Capricorn'=>'♑','Aquarius'=>'♒','Pisces'=>'♓',
            ];
            $currentSign = $profile->horoscope->horoscope_sign->name;
        @endphp
        <div class="text-center mb-8 animate-fade-in">
            <p class="font-sans text-y2k-violet/60 text-sm mb-2">Your current sun sign</p>
            <div class="inline-flex items-center gap-3 px-6 py-3 card-y2k">
                <span class="text-3xl">{{ $signEmojis[$currentSign] ?? '✨' }}</span>
                <span class="font-header text-y2k text-2xl">{{ $currentSign }}</span>
            </div>
        </div>
    @endif

    {{-- Sun Sign Picker --}}
    <form action="{{ route('hub.profile.horoscope.save') }}" method="POST"
          class="card-y2k animate-fade-in mb-6" style="animation-delay: 80ms"
          x-data="{ selected: {{ $profile->horoscope?->horoscope_sign?->id ?? 'null' }} }">
        @csrf

        <h2 class="font-subheader text-y2k text-base mb-4 border-b border-y2k-violet/10 pb-3">
            Select Your Sun Sign
        </h2>

        <input type="hidden" name="sign_id" :value="selected">

        @php
            $signData = [
                ['name' => 'Aries',       'emoji' => '♈', 'dates' => 'Mar 21 – Apr 19'],
                ['name' => 'Taurus',      'emoji' => '♉', 'dates' => 'Apr 20 – May 20'],
                ['name' => 'Gemini',      'emoji' => '♊', 'dates' => 'May 21 – Jun 20'],
                ['name' => 'Cancer',      'emoji' => '♋', 'dates' => 'Jun 21 – Jul 22'],
                ['name' => 'Leo',         'emoji' => '♌', 'dates' => 'Jul 23 – Aug 22'],
                ['name' => 'Virgo',       'emoji' => '♍', 'dates' => 'Aug 23 – Sep 22'],
                ['name' => 'Libra',       'emoji' => '♎', 'dates' => 'Sep 23 – Oct 22'],
                ['name' => 'Scorpio',     'emoji' => '♏', 'dates' => 'Oct 23 – Nov 21'],
                ['name' => 'Sagittarius', 'emoji' => '♐', 'dates' => 'Nov 22 – Dec 21'],
                ['name' => 'Capricorn',   'emoji' => '♑', 'dates' => 'Dec 22 – Jan 19'],
                ['name' => 'Aquarius',    'emoji' => '♒', 'dates' => 'Jan 20 – Feb 18'],
                ['name' => 'Pisces',      'emoji' => '♓', 'dates' => 'Feb 19 – Mar 20'],
            ];
        @endphp

        <div class="grid grid-cols-3 sm:grid-cols-4 gap-3 mb-6">
            @foreach($signs as $sign)
                @php
                    $meta = collect($signData)->firstWhere('name', $sign->name) ?? ['emoji' => '✨', 'dates' => ''];
                @endphp
                <button type="button"
                        @click="selected = {{ $sign->id }}"
                        :class="selected === {{ $sign->id }}
                            ? 'border-y2k-pink bg-y2k-pink/10 text-y2k scale-105 shadow-lg'
                            : 'border-y2k-violet/20 text-y2k-violet/70 hover:border-y2k-violet/50 hover:scale-102'"
                        class="py-3 px-2 rounded-y2k border-2 transition-all duration-200 text-center bg-white/30 cursor-pointer">
                    <div class="text-2xl mb-1">{{ $meta['emoji'] }}</div>
                    <div class="font-subheader text-xs">{{ $sign->name }}</div>
                    <div class="font-sans text-y2k-violet/40 text-xs mt-0.5">{{ $meta['dates'] }}</div>
                </button>
            @endforeach
        </div>

        <button type="submit" :disabled="!selected"
                class="btn-gradient w-full py-3 text-sm disabled:opacity-40 disabled:cursor-not-allowed">
            Save Sun Sign
        </button>
    </form>

    {{-- Full Birth Chart Link --}}
    <div class="card-y2k animate-fade-in" style="animation-delay: 160ms">
        <div class="flex items-start gap-4">
            <div class="text-3xl flex-shrink-0">🔮</div>
            <div class="flex-1">
                <h2 class="font-subheader text-y2k text-base mb-1">Full Birth Chart</h2>
                <p class="font-sans text-y2k-violet/70 text-sm mb-4">
                    Go deeper — generate your complete birth chart with sun, moon, and rising signs,
                    planetary positions, and element distributions.
                </p>
                <a href="{{ route('birthchart.input') }}"
                   class="inline-block px-5 py-2 font-subheader text-sm text-white rounded-y2k-xl
                          bg-gradient-to-r from-y2k-violet to-y2k-pink hover:shadow-lg transition-shadow">
                    Generate Birth Chart →
                </a>
            </div>
        </div>
    </div>

</div>
@endsection
