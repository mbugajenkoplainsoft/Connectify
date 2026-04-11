@extends('layouts.app')

@section('title', __('ui.birthchart.result_page_title').' • '.config('app.name'))
@push('head')
    <meta name="description" content="{{ __('ui.birthchart.result_meta_description') }}">
    <style>
        @media print {
            .no-print { display: none !important; }
            #animated-bg { display: none !important; }
            body { background: white !important; }
            .card-y2k { box-shadow: none !important; border: 1px solid #eee !important; }
        }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .animate-fade-in { animation: fadeIn 0.5s ease forwards; }
        
        /* SVG Chart Styling */
        .chart-svg-container {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 250px;
        }
        
        .chart-svg-container svg {
            max-width: 100%;
            height: auto;
            filter: drop-shadow(0 8px 24px rgba(68, 33, 245, 0.2));
        }
        
        /* Element distribution colors */
        .element-fire { --element-color: #FF6B35; }
        .element-earth { --element-color: #004E89; }
        .element-air { --element-color: #F7B801; }
        .element-water { --element-color: #9B59B6; }
        
        .element-badge {
            background: var(--element-color);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 9999px;
            font-weight: 600;
            display: inline-block;
            margin: 0.25rem;
        }
    </style>

    @if(empty($chartData))
    <script>
        window.addEventListener('load', function() {
            setTimeout(() => {
                if (confirm(@json(__('ui.birthchart.no_data_confirm')))) {
                    window.close();
                } else {
                    window.location.href = "{{ route('birthchart.input') }}";
                }
            }, 3000);
        });
    </script>
    @endif
@endpush

@section('body-classes','min-h-screen font-sans relative')
@section('wrapper-classes','max-w-7xl mx-auto px-4 py-8 relative z-10')

@section('content')
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8 pb-6 border-b border-white/20 animate-fade-in">
        <div>
            <h1 class="text-4xl font-header text-y2k drop-shadow">🌟 {{ __('ui.birthchart.result_heading') }}</h1>
            @if(isset($input))
            <p class="text-y2k-pink/90 mt-2 font-subheader text-sm">
                <span class="font-medium">{{ $input['birthplace'] }}</span> 
                • {{ \Carbon\Carbon::parse($input['birthdate'])->locale(app()->getLocale())->translatedFormat(__('ui.birthchart.date_format')) }}
                • {{ $input['birthtime'] }}
                @if(!empty($input['timezone']))
                    • {{ $input['timezone'] }}
                @endif
            </p>
            @endif
        </div>
        <div class="flex flex-wrap items-center justify-start gap-2 no-print">
            @if(auth()->check())
            <a href="{{ route('hub.profile.horoscope') }}"
               class="px-4 py-2 text-y2k-pink hover:text-y2k font-subheader transition inline-flex items-center gap-1 rounded-y2k hover:bg-white/10 whitespace-nowrap">
                ← {{ __('ui.birthchart.profile_link') }}
            </a>
            @endif
            <a href="{{ route('birthchart.input') }}"
               class="px-4 py-2 text-y2k-pink hover:text-y2k font-subheader transition inline-flex items-center gap-1 rounded-y2k hover:bg-white/10 whitespace-nowrap">
                ↺ {{ __('ui.birthchart.new_chart_link') }}
            </a>
        </div>
    </div>

    @if(!empty($savedToProfile))
    <div class="mb-6 p-4 card-y2k border-green-400/50 animate-fade-in no-print" role="alert">
        <p class="font-subheader text-green-700">
            {{ __('ui.birthchart.saved_to_profile_notice') }} —
            <a href="{{ route('hub.profile.horoscope') }}" class="underline hover:no-underline">{{ __('ui.birthchart.saved_to_profile_link') }}</a>
        </p>
    </div>
    @endif

    @if(!empty($chartData))
        <!-- Main Grid Layout -->
        <div class="grid grid-cols-1 xl:grid-cols-4 gap-10">
            
            <!-- Chart Wheel - Main Visual (Spans 2 columns) -->
            <div class="xl:col-span-2 animate-fade-in" style="animation-delay: 50ms">
                <div class="card-y2k h-min flex flex-col">
                    <h2 class="text-2xl font-subheader mb-4 flex items-center gap-2 text-y2k">
                        <span>🔮</span> {{ __('ui.birthchart.chart_wheel_title') }}
                    </h2>
                    @if($svgWheel)
                        <div class="chart-svg-container flex-1">
                            {!! $svgWheel !!}
                        </div>
                    @else
                        <div class="aspect-square bg-y2k-gradient/20 rounded-y2k-lg flex flex-col items-center justify-center border-2 border-dashed border-y2k-violet/40 backdrop-blur-sm">
                            <div class="text-center p-4">
                                <p class="text-y2k-violet mb-2 font-subheader">{{ __('ui.birthchart.chart_visualization_placeholder') }}</p>
                                <p class="text-xs text-y2k-blue/80 font-sans">{{ __('ui.birthchart.chart_visualization_loading') }}</p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Right Column: Key Info Cards -->
            <div class="xl:col-span-2 space-y-10 animate-fade-in" style="animation-delay: 100ms">
                
                <!-- Sun, Moon, Rising (Angles) -->
                <div class="card-y2k">
                    <h3 class="text-xl font-subheader mb-4 text-y2k">⭐ {{ __('ui.birthchart.key_planets_title') }}</h3>
                    <div class="space-y-3">
                        @php
                            $sun = collect($chartData['planets'] ?? [])->firstWhere('name', 'Sun');
                            $moon = collect($chartData['planets'] ?? [])->firstWhere('name', 'Moon');
                            $asc = $chartData['houses'][1] ?? null;
                            $mc = $chartData['houses'][10] ?? null;
                        @endphp
                        
                        @if($sun)
                        <div class="p-3 bg-yellow-300/20 border-l-4 border-yellow-400 rounded-y2k">
                            <div class="text-sm text-y2k-violet/80 font-subheader">☀️ {{ __('ui.birthchart.sun_label') }}</div>
                            <div class="font-subheader text-y2k mt-1">{{ $sun['sign'] }} {{ $sun['degree'] }}°</div>
                        </div>
                        @endif
                        
                        @if($moon)
                        <div class="p-3 bg-blue-300/20 border-l-4 border-blue-400 rounded-y2k">
                            <div class="text-sm text-y2k-violet/80 font-subheader">🌙 {{ __('ui.birthchart.moon_label') }}</div>
                            <div class="font-subheader text-y2k mt-1">{{ $moon['sign'] }} {{ $moon['degree'] }}°</div>
                        </div>
                        @endif
                        
                        @if($asc)
                        <div class="p-3 bg-rose-300/20 border-l-4 border-rose-400 rounded-y2k">
                            <div class="text-sm text-y2k-violet/80 font-subheader">🌅 {{ __('ui.birthchart.ascendant_label') }}</div>
                            <div class="font-subheader text-y2k mt-1">{{ $asc['sign'] }} {{ $asc['degree'] }}°</div>
                        </div>
                        @endif
                        
                        @if($mc)
                        <div class="p-3 bg-purple-300/20 border-l-4 border-purple-400 rounded-y2k">
                            <div class="text-sm text-y2k-violet/80 font-subheader">🎯 {{ __('ui.birthchart.midheaven_label') }}</div>
                            <div class="font-subheader text-y2k mt-1">{{ $mc['sign'] }} {{ $mc['degree'] }}°</div>
                        </div>
                        @endif
                    </div>
                </div>

                <!-- Extended Points (Lilith, North Node, etc) -->
                @php $extendedPoints = $chartData['extended_points'] ?? []; @endphp
                @if(!empty($extendedPoints))
                <div class="card-y2k">
                    <h3 class="text-xl font-subheader mb-4 text-y2k">✨ {{ __('ui.birthchart.extended_points_title') }}</h3>
                    <div class="space-y-3">
                        @foreach($extendedPoints as $point)
                            @php
                                $iconMap = [
                                    'Lilith' => '💫',
                                    'N Node' => '🌙',
                                    'S Node' => '🌙',
                                    'Chiron' => '🔑',
                                    'Pars Fortuna' => '🎰',
                                ];
                                $icon = $iconMap[$point['name']] ?? '⭐';
                            @endphp
                            <div class="p-3 bg-indigo-300/20 border-l-4 border-indigo-400 rounded-y2k">
                                <div class="text-sm text-y2k-violet/80 font-subheader">{{ $icon }} {{ $point['name'] }}</div>
                                <div class="font-subheader text-y2k mt-1">{{ $point['sign'] }} {{ $point['degree'] }}°</div>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif

                <!-- Element Distribution -->
                @if($elementDistribution)
                <div class="card-y2k">
                    <h3 class="text-xl font-subheader mb-4 text-y2k">🔥 {{ __('ui.birthchart.elements_title') }}</h3>
                    <div class="grid grid-cols-2 gap-6">
                        <div class="p-3 bg-red-400/20 rounded-y2k text-center">
                            <div class="text-2xl font-bold text-red-500">{{ $elementDistribution['Fire'] ?? 0 }}</div>
                            <div class="text-xs text-y2k-violet/80 font-subheader mt-1">{{ __('ui.birthchart.element_fire') }}</div>
                        </div>
                        <div class="p-3 bg-amber-400/20 rounded-y2k text-center">
                            <div class="text-2xl font-bold text-amber-600">{{ $elementDistribution['Earth'] ?? 0 }}</div>
                            <div class="text-xs text-y2k-violet/80 font-subheader mt-1">{{ __('ui.birthchart.element_earth') }}</div>
                        </div>
                        <div class="p-3 bg-yellow-300/20 rounded-y2k text-center">
                            <div class="text-2xl font-bold text-yellow-600">{{ $elementDistribution['Air'] ?? 0 }}</div>
                            <div class="text-xs text-y2k-violet/80 font-subheader mt-1">{{ __('ui.birthchart.element_air') }}</div>
                        </div>
                        <div class="p-3 bg-blue-400/20 rounded-y2k text-center">
                            <div class="text-2xl font-bold text-blue-600">{{ $elementDistribution['Water'] ?? 0 }}</div>
                            <div class="text-xs text-y2k-violet/80 font-subheader mt-1">{{ __('ui.birthchart.element_water') }}</div>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Modality Distribution -->
                @if($modalityDistribution)
                <div class="card-y2k">
                    <h3 class="text-xl font-subheader mb-4 text-y2k">♻️ {{ __('ui.birthchart.modalities_title') }}</h3>
                    <div class="grid grid-cols-3 gap-6">
                        <div class="p-3 bg-purple-400/20 rounded-y2k text-center">
                            <div class="text-2xl font-bold text-purple-500">{{ $modalityDistribution['Cardinal'] ?? 0 }}</div>
                            <div class="text-xs text-y2k-violet/80 font-subheader mt-1">{{ __('ui.birthchart.modality_cardinal') }}</div>
                        </div>
                        <div class="p-3 bg-indigo-400/20 rounded-y2k text-center">
                            <div class="text-2xl font-bold text-indigo-600">{{ $modalityDistribution['Fixed'] ?? 0 }}</div>
                            <div class="text-xs text-y2k-violet/80 font-subheader mt-1">{{ __('ui.birthchart.modality_fixed') }}</div>
                        </div>
                        <div class="p-3 bg-cyan-400/20 rounded-y2k text-center">
                            <div class="text-2xl font-bold text-cyan-600">{{ $modalityDistribution['Mutable'] ?? 0 }}</div>
                            <div class="text-xs text-y2k-violet/80 font-subheader mt-1">{{ __('ui.birthchart.modality_mutable') }}</div>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Gender Distribution -->
                @if($genderDistribution)
                <div class="card-y2k">
                    <h3 class="text-xl font-subheader mb-4 text-y2k">♂️♀️ {{ __('ui.birthchart.polarity_title') }}</h3>
                    <div class="grid grid-cols-2 gap-6">
                        <div class="p-3 bg-orange-400/20 rounded-y2k text-center">
                            <div class="text-2xl font-bold text-orange-600">{{ $genderDistribution['Masculine'] ?? 0 }}</div>
                            <div class="text-xs text-y2k-violet/80 font-subheader mt-1">{{ __('ui.birthchart.polarity_masculine') }}</div>
                        </div>
                        <div class="p-3 bg-pink-400/20 rounded-y2k text-center">
                            <div class="text-2xl font-bold text-pink-600">{{ $genderDistribution['Feminine'] ?? 0 }}</div>
                            <div class="text-xs text-y2k-violet/80 font-subheader mt-1">{{ __('ui.birthchart.polarity_feminine') }}</div>
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>

        <!-- All Planets Section -->
        <div class="mt-6 card-y2k animate-fade-in" style="animation-delay: 150ms">
            <h2 class="text-2xl font-subheader mb-4 flex items-center gap-2 text-y2k">
                <span>☿️</span> {{ __('ui.birthchart.planetary_positions_title') }}
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @php $planets = $chartData['planets'] ?? []; @endphp
                @forelse($planets as $planet)
                    @php
                        $houseNum = $planet['house'] ?? null;
                        $houseInfo = $houseNum && isset($chartData['houses'][$houseNum]) 
                            ? __('ui.birthchart.house_number', ['number' => $houseNum])
                            : __('ui.birthchart.not_available');
                    @endphp
                    <div class="p-3 bg-y2k-blue/20 rounded-y2k hover:bg-y2k-blue/40 transition border border-y2k-violet/30">
                        <div class="flex items-center justify-between mb-2">
                            <span class="font-subheader text-y2k/90">{{ $planet['name'] }}</span>
                            @if($planet['retrograde'])
                                <span class="text-xs text-red-400 font-subheader" title="{{ __('ui.birthchart.retrograde') }}">℞</span>
                            @endif
                        </div>
                        <div class="text-sm space-y-1">
                            <div class="flex justify-between text-y2k-violet/90">
                                <span>{{ __('ui.birthchart.label_sign') }}:</span>
                                <span class="font-medium">{{ $planet['sign'] ?? '—' }}</span>
                            </div>
                            <div class="flex justify-between text-y2k-violet/90">
                                <span>{{ __('ui.birthchart.label_degree') }}:</span>
                                <span class="font-mono text-y2k-blue">{{ $planet['degree'] ?? '—' }}°</span>
                            </div>
                            <div class="flex justify-between text-y2k-violet/90">
                                <span>{{ __('ui.birthchart.label_house') }}:</span>
                                <span class="font-mono text-y2k-blue">{{ $houseInfo }}</span>
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="text-y2k-violet/80 text-sm italic col-span-full">{{ __('ui.birthchart.no_planetary_data') }}</p>
                @endforelse
            </div>
        </div>

        <!-- Extended Points Section -->
        @php $extendedPoints = $chartData['extended_points'] ?? []; @endphp
        @if(!empty($extendedPoints))
        <div class="mt-6 card-y2k animate-fade-in" style="animation-delay: 175ms">
            <h2 class="text-2xl font-subheader mb-4 flex items-center gap-2 text-y2k">
                <span>✨</span> {{ __('ui.birthchart.extended_chart_points_title') }}
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($extendedPoints as $point)
                    @php
                        $houseNum = $point['house'] ?? null;
                        $houseInfo = $houseNum && isset($chartData['houses'][$houseNum]) 
                            ? __('ui.birthchart.house_number', ['number' => $houseNum])
                            : __('ui.birthchart.not_available');
                        $iconMap = [
                            'Lilith' => '💫',
                            'N Node' => '🌙',
                            'S Node' => '🌙',
                            'Chiron' => '🔑',
                            'Pars Fortuna' => '🎰',
                        ];
                        $icon = $iconMap[$point['name']] ?? '⭐';
                    @endphp
                    <div class="p-3 bg-indigo-400/20 rounded-y2k hover:bg-indigo-400/40 transition border border-indigo-300/40">
                        <div class="flex items-center justify-between mb-2">
                            <span class="font-subheader text-y2k/90">{{ $icon }} {{ $point['name'] }}</span>
                            @if($point['retrograde'])
                                <span class="text-xs text-red-400 font-subheader" title="{{ __('ui.birthchart.retrograde') }}">℞</span>
                            @endif
                        </div>
                        <div class="text-sm space-y-1">
                            <div class="flex justify-between text-y2k-violet/90">
                                <span>{{ __('ui.birthchart.label_sign') }}:</span>
                                <span class="font-medium">{{ $point['sign'] ?? '—' }}</span>
                            </div>
                            <div class="flex justify-between text-y2k-violet/90">
                                <span>{{ __('ui.birthchart.label_degree') }}:</span>
                                <span class="font-mono text-y2k-blue">{{ $point['degree'] ?? '—' }}°</span>
                            </div>
                            <div class="flex justify-between text-y2k-violet/90">
                                <span>{{ __('ui.birthchart.label_house') }}:</span>
                                <span class="font-mono text-y2k-blue">{{ $houseInfo }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        @endif

        <!-- Houses Section -->
        <div class="mt-6 card-y2k animate-fade-in" style="animation-delay: 200ms">
            <h2 class="text-2xl font-subheader mb-4 flex items-center gap-2 text-y2k">
                <span>🏠</span> {{ __('ui.birthchart.houses_cusps_title') }}
            </h2>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-6">
                @for($i = 1; $i <= 12; $i++)
                    @php $house = $chartData['houses'][$i] ?? null; @endphp
                    <div class="p-3 bg-y2k-blue/20 rounded-y2k hover:bg-y2k-blue/30 transition border border-y2k-violet/20">
                        <div class="text-xs text-y2k-violet/70 font-subheader mb-1">{{ __('ui.birthchart.house_number', ['number' => $i]) }}</div>
                        <div class="font-subheader text-y2k text-sm">{{ $house['sign'] ?? '—' }}</div>
                        @if(isset($house['degree']) && is_numeric($house['degree']))
                            <div class="text-xs text-y2k-blue/80 font-mono">{{ number_format($house['degree'], 1) }}°</div>
                        @endif
                    </div>
                @endfor
            </div>
        </div>

        <!-- Aspects Section -->
        @if(!empty($chartData['aspects']))
        <div class="mt-6 card-y2k animate-fade-in" style="animation-delay: 250ms">
            <h2 class="text-2xl font-subheader mb-4 flex items-center gap-2 text-y2k">
                <span>⚡</span> {{ __('ui.birthchart.major_aspects_title') }}
            </h2>
            <div class="space-y-2 max-h-96 overflow-y-auto pr-2 custom-scrollbar">
                @foreach($chartData['aspects'] as $aspect)
                    @php
                        $aspectColors = [
                            'conjunction' => 'text-yellow-300 bg-yellow-500/20',
                            'opposition' => 'text-red-300 bg-red-500/20',
                            'trine' => 'text-green-300 bg-green-500/20',
                            'square' => 'text-orange-300 bg-orange-500/20',
                            'sextile' => 'text-blue-300 bg-blue-500/20',
                            'quincunx' => 'text-purple-300 bg-purple-500/20',
                            'semi-sextile' => 'text-indigo-300 bg-indigo-500/20',
                        ];
                        $aspectType = strtolower($aspect['type'] ?? '');
                        $colorClass = $aspectColors[$aspectType] ?? 'text-y2k-violet bg-y2k-violet/20';
                    @endphp
                    <div class="flex items-center justify-between p-3 bg-y2k-blue/20 rounded-y2k hover:bg-y2k-blue/30 transition border border-y2k-violet/20">
                        <span class="font-subheader {{ $colorClass }} px-2 py-1 rounded-y2k text-sm">
                            {{ $aspect['planet1'] ?? '?' }} 
                            <span class="font-bold">{{ strtoupper(substr($aspect['type'] ?? '?', 0, 3)) }}</span>
                            {{ $aspect['planet2'] ?? '?' }}
                        </span>
                        @if(isset($aspect['orb']) && is_numeric($aspect['orb']))
                            <span class="text-xs text-y2k-blue/80 font-mono">{{ __('ui.birthchart.orb_value', ['value' => number_format($aspect['orb'], 2)]) }}</span>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
        @endif

        <!-- Chart Information Section -->
        @if(!empty($chartData['chart_info']))
        <div class="mt-6 card-y2k animate-fade-in" style="animation-delay: 300ms">
            <h3 class="text-2xl font-subheader text-y2k mb-4">📋 {{ __('ui.birthchart.technical_info_title') }}</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
                @if($chartData['chart_info']['location'] ?? null)
                    <div class="p-3 bg-y2k-blue/20 rounded-y2k border border-y2k-violet/20">
                        <span class="text-y2k-violet/80 font-subheader text-xs block">📍 {{ __('ui.birthchart.birth_location_label') }}</span>
                        <p class="font-medium text-y2k mt-1">{{ $chartData['chart_info']['location'] }}</p>
                    </div>
                @endif
                @if($chartData['chart_info']['timezone'] ?? null)
                    <div class="p-3 bg-y2k-blue/20 rounded-y2k border border-y2k-violet/20">
                        <span class="text-y2k-violet/80 font-subheader text-xs block">🕐 {{ __('ui.birthchart.timezone_label') }}</span>
                        <p class="font-mono text-y2k mt-1">{{ $chartData['chart_info']['timezone'] }}</p>
                    </div>
                @endif
                @if($chartData['chart_info']['julian_day'] ?? null)
                    <div class="p-3 bg-y2k-blue/20 rounded-y2k border border-y2k-violet/20">
                        <span class="text-y2k-violet/80 font-subheader text-xs block">📅 {{ __('ui.birthchart.julian_day_label') }}</span>
                        <p class="font-mono text-y2k mt-1">{{ number_format($chartData['chart_info']['julian_day'], 4) }}</p>
                    </div>
                @endif
                @if($chartData['chart_info']['sidereal_time'] ?? null)
                    <div class="p-3 bg-y2k-blue/20 rounded-y2k border border-y2k-violet/20">
                        <span class="text-y2k-violet/80 font-subheader text-xs block">⏰ {{ __('ui.birthchart.sidereal_time_label') }}</span>
                        <p class="font-mono text-y2k mt-1">{{ $chartData['chart_info']['sidereal_time'] }}</p>
                    </div>
                @endif
            </div>
        </div>
        @endif

        <!-- Action Buttons -->
        <div class="mt-8 flex flex-wrap gap-3 justify-center no-print animate-fade-in" style="animation-delay: 350ms">
            <button onclick="window.print()"
                    class="btn-gradient inline-flex items-center gap-2 rounded-y2k-xl whitespace-nowrap">
                <span>🖨️</span> <span class="font-subheader">{{ __('ui.birthchart.print_button') }}</span>
            </button>
            <button onclick="navigator.clipboard.writeText(window.location.href).then(() => alert(@json(__('ui.birthchart.link_copied'))))"
                    class="btn-gradient inline-flex items-center gap-2 rounded-y2k-xl whitespace-nowrap">
                <span>🔗</span> <span class="font-subheader">{{ __('ui.birthchart.copy_link_button') }}</span>
            </button>
            <a href="{{ route('birthchart.input') }}"
               class="px-6 py-3 border border-y2k-violet/40 text-y2k rounded-y2k-xl hover:bg-y2k-blue/20 transition inline-flex items-center gap-2 font-subheader whitespace-nowrap">
                <span>↺</span> {{ __('ui.birthchart.new_chart_link') }}
            </a>
            @if(auth()->check())
            <a href="{{ route('hub.profile.horoscope') }}"
               class="px-6 py-3 border border-y2k-violet/40 text-y2k rounded-y2k-xl hover:bg-y2k-blue/20 transition inline-flex items-center gap-2 font-subheader whitespace-nowrap">
                <span>←</span> {{ __('ui.birthchart.back_to_profile') }}
            </a>
            @endif
        </div>

    @else
        <!-- Error / Empty State -->
        <div class="card-y2k border-red-400/50 text-center animate-fade-in">
            <p class="text-red-200 font-subheader text-lg">⚠️ {{ __('ui.birthchart.error_title') }}</p>
            <p class="text-red-300/90 mt-2 font-sans">{{ __('ui.birthchart.error_subtitle') }}</p>
            <a href="{{ route('birthchart.input') }}" 
               class="inline-block mt-4 px-6 py-2 bg-red-500/80 text-white rounded-y2k-xl hover:bg-red-500 transition font-subheader">
                ← {{ __('ui.birthchart.go_back') }}
            </a>
        </div>
    @endif

    <!-- Footer Note -->
    <div class="mt-12 text-center text-xs text-y2k-violet/70 font-sans no-print animate-fade-in" style="animation-delay: 400ms">
        <p>{{ __('ui.birthchart.footer_note') }}</p>
    </div>
@endsection
