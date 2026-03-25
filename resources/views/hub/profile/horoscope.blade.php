@extends('layouts.app')

@section('title', __('ui.horoscope.title') . ' • ' . config('app.name'))
@push('head')
    <meta name="description" content="Your birth chart and astrological profile.">
@endpush

@section('body-classes', 'relative')
@section('wrapper-classes', 'min-h-screen py-10 px-4 sm:px-6 lg:px-8 relative overflow-hidden')

@section('content')
<div class="max-w-2xl mx-auto relative z-10">

    {{-- Back --}}
    <a href="{{ route('hub.profile.index') }}"
       class="inline-flex items-center gap-2 font-subheader text-y2k-violet/80 hover:text-y2k text-sm mb-8 transition-colors">
        {{ __('ui.common.back_to_profile') }}
    </a>

    {{-- Header --}}
    <div class="text-center mb-10 animate-fade-in">
        <h1 class="text-4xl font-header text-y2k drop-shadow-lg">{{ __('ui.horoscope.title') }}</h1>
        <p class="mt-2 font-subheader text-y2k-pink text-base">{{ __('ui.horoscope.subtitle') }}</p>
    </div>

    @if($hasFullChart)
        {{-- ── Saved full birth chart summary ────────────────────────────── --}}
        @php
            $signEmojis = [
                'Aries'=>'♈','Taurus'=>'♉','Gemini'=>'♊','Cancer'=>'♋',
                'Leo'=>'♌','Virgo'=>'♍','Libra'=>'♎','Scorpio'=>'♏',
                'Sagittarius'=>'♐','Capricorn'=>'♑','Aquarius'=>'♒','Pisces'=>'♓',
            ];
            $horoscope  = $profile->horoscope;
            $placements = $horoscope->placements->keyBy(fn($p) => $p->horoscope_type?->name);

            $sunSign  = $horoscope->horoscope_sign?->name;
            $moonSign = $placements->get('Moon')?->horoscope_sign?->name;

            // Ascendant = House 1 cusp stored in house_cusps JSON on anchor row
            $houseCusps = $horoscope->house_cusps ?? [];
            $ascSign    = $houseCusps[1]['sign'] ?? null;

            $location = $horoscope->birth_location;
            $savedAt  = $horoscope->updated_at?->format('F j, Y');
        @endphp

        <div class="card-y2k animate-fade-in mb-6" style="animation-delay: 80ms">
            <h2 class="font-subheader text-y2k text-base mb-5 border-b border-y2k-violet/10 pb-3 flex items-center gap-2">
                🔮 Your Birth Chart
                @if($location)
                    <span class="text-xs text-y2k-violet/50 font-sans font-normal">• {{ $location }}</span>
                @endif
            </h2>

            <div class="grid grid-cols-3 gap-4 mb-6">
                {{-- Sun --}}
                <div class="text-center p-4 bg-yellow-300/10 rounded-y2k border border-yellow-400/20">
                    <div class="text-2xl mb-1">{{ $signEmojis[$sunSign] ?? '✨' }}</div>
                    <div class="text-xs text-y2k-violet/60 font-subheader mb-0.5">{{ __('ui.horoscope.sun_sign') }}</div>
                    <div class="font-subheader text-y2k text-sm">{{ $sunSign ?? '—' }}</div>
                </div>

                {{-- Moon --}}
                <div class="text-center p-4 bg-blue-300/10 rounded-y2k border border-blue-400/20">
                    <div class="text-2xl mb-1">{{ $signEmojis[$moonSign] ?? '🌙' }}</div>
                    <div class="text-xs text-y2k-violet/60 font-subheader mb-0.5">{{ __('ui.horoscope.moon_sign') }}</div>
                    <div class="font-subheader text-y2k text-sm">{{ $moonSign ?? '—' }}</div>
                </div>

                {{-- Ascendant --}}
                <div class="text-center p-4 bg-rose-300/10 rounded-y2k border border-rose-400/20">
                    <div class="text-2xl mb-1">{{ $signEmojis[$ascSign] ?? '🌅' }}</div>
                    <div class="text-xs text-y2k-violet/60 font-subheader mb-0.5">{{ __('ui.horoscope.rising_sign') }}</div>
                    <div class="font-subheader text-y2k text-sm">{{ $ascSign ?? '—' }}</div>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row gap-3">
                <a href="{{ route('birthchart.saved') }}"
                   class="flex-1 text-center px-5 py-3 font-subheader text-sm text-white rounded-y2k-xl
                          bg-gradient-to-r from-y2k-violet to-y2k-pink hover:shadow-lg transition-shadow">
                    {{ __('ui.horoscope.view_chart') }} →
                </a>
                <a href="{{ route('birthchart.input') }}"
                   class="text-center px-5 py-3 font-subheader text-sm rounded-y2k-xl border
                          border-y2k-violet/30 text-y2k-violet/70 hover:border-y2k-violet hover:text-y2k transition-colors">
                    {{ __('ui.horoscope.regenerate') }} ↺
                </a>
            </div>

            @if($savedAt)
                <p class="text-xs text-y2k-violet/40 font-sans text-center mt-4">Last updated {{ $savedAt }}</p>
            @endif
        </div>

    @else
        {{-- ── No full chart yet ──────────────────────────────────────────── --}}

        {{-- Success --}}
        @if(session('status') === 'horoscope-saved')
            <div class="mb-6 p-4 card-y2k border-green-400/50 animate-fade-in" role="alert">
                <p class="font-subheader text-green-700">{{ __('ui.horoscope.sign_saved') }}</p>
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
                <p class="font-sans text-y2k-violet/60 text-sm mb-2">{{ __('ui.horoscope.sun_sign') }}</p>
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
                {{ __('ui.horoscope.pick_sun') }}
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
                {{ __('ui.horoscope.save_sign') }}
            </button>
        </form>

        {{-- Full Birth Chart CTA --}}
        <div class="card-y2k animate-fade-in" style="animation-delay: 160ms">
            <div class="flex items-start gap-4">
                <div class="text-3xl flex-shrink-0">🔮</div>
                <div class="flex-1">
                    <h2 class="font-subheader text-y2k text-base mb-1">{{ __('ui.horoscope.birth_chart_cta') }}</h2>
                    <p class="font-sans text-y2k-violet/70 text-sm mb-4">
                        {{ __('ui.horoscope.birth_chart_hint') }}
                    </p>
                    <a href="{{ route('birthchart.input') }}"
                       class="inline-block px-5 py-2 font-subheader text-sm text-white rounded-y2k-xl
                              bg-gradient-to-r from-y2k-violet to-y2k-pink hover:shadow-lg transition-shadow">
                        {{ __('ui.horoscope.birth_chart_cta') }} →
                    </a>
                </div>
            </div>
        </div>

    @endif

</div>
@endsection
