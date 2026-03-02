<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Your personalized natal birth chart">
    <title>Your Birth Chart • {{ config('app.name', 'Starluck') }}</title>
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <style>
        @media print {
            .no-print { display: none !important; }
            #animated-bg { display: none !important; }
            body { background: white !important; }
            .chart-container { box-shadow: none !important; border: 1px solid #eee !important; }
        }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .animate-fade-in { animation: fadeIn 0.5s ease forwards; }
    </style>
    
    <script>
        @if(empty($chartData))
        window.addEventListener('load', function() {
            setTimeout(() => {
                if (confirm('No chart data available. Close this tab?')) {
                    window.close();
                } else {
                    window.location.href = "{{ route('birthchart.input') }}";
                }
            }, 3000);
        });
        @endif
    </script>
</head>
<body class="min-h-screen font-sans relative">
    <!-- Animated Background -->
    <canvas id="animated-bg"></canvas>
    
    <div class="max-w-6xl mx-auto px-4 py-8 relative z-10">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8 pb-6 border-b border-white/20">
            <div class="animate-fade-in">
                <h1 class="text-3xl font-header text-y2k drop-shadow">🌟 Your Natal Chart</h1>
                @if(isset($input))
                <p class="text-y2k-pink/90 mt-1 font-subheader">
                    <span class="font-medium">{{ $input['birthplace'] }}</span> 
                    • {{ \Carbon\Carbon::parse($input['birthdate'])->format('F j, Y') }}
                    • {{ $input['birthtime'] }}
                    @if(!empty($input['timezone']))
                        • {{ $input['timezone'] }}
                    @endif
                </p>
                @endif
            </div>
            <div class="flex items-center gap-3 no-print animate-fade-in" style="animation-delay: 100ms">
                <a href="{{ route('birthchart.input') }}" 
                   class="px-4 py-2 text-y2k-pink hover:text-y2k font-subheader transition flex items-center gap-1 rounded-y2k hover:bg-white/10">
                    ← New Chart
                </a>
            </div>
        </div>

        @if(!empty($chartData))
            <!-- Chart Display Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- Chart Wheel / Visualization Area -->
                <div class="lg:col-span-2 card-y2k chart-container animate-fade-in">
                    <h2 class="text-xl font-subheader mb-4 flex items-center gap-2 text-y2k">
                        <span>🔮</span> Chart Wheel
                    </h2>
                    <div id="chart-wheel" class="aspect-square bg-y2k-gradient/20 rounded-y2k-lg flex flex-col items-center justify-center border-2 border-dashed border-y2k-violet/40 backdrop-blur-sm">
                        <div class="text-center p-4">
                            <p class="text-y2k-violet mb-2 font-subheader">Birth chart visualization</p>
                            <p class="text-xs text-y2k-blue/80 font-sans">[Chart rendering integration pending]</p>
                        </div>
                        
                        @if(app()->environment('local') || request()->has('debug'))
                            <details class="mt-4 w-full max-w-md">
                                <summary class="cursor-pointer text-sm text-y2k hover:text-y2k-pink font-subheader">
                                    🔍 Show Raw API Response (Debug)
                                </summary>
                                <pre class="mt-2 p-3 bg-y2k-blue/30 text-green-300 text-xs rounded-y2k overflow-auto max-h-64 font-mono">
{{ json_encode($chartData['_raw'] ?? $chartData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}
                                </pre>
                            </details>
                        @endif
                    </div>
                </div>

                <!-- Planetary Positions -->
                <div class="card-y2k animate-fade-in" style="animation-delay: 100ms">
                    <h2 class="text-xl font-subheader mb-4 flex items-center gap-2 text-y2k">
                        <span>☿</span> Planets
                    </h2>
                    <div class="space-y-2 max-h-80 overflow-y-auto pr-2 custom-scrollbar">
                        @php $planets = $chartData['planets'] ?? []; @endphp
                        @forelse($planets as $planet)
                            <div class="flex justify-between items-center py-2 px-3 bg-y2k-blue/20 rounded-y2k hover:bg-y2k-blue/30 transition font-subheader">
                                <span class="text-y2k/90">
                                    {{ $planet['name'] ?? '—' }}
                                    @if(!empty($planet['retrograde']))
                                        <span class="text-xs text-red-400" title="Retrograde">℞</span>
                                    @endif
                                </span>
                                <span class="text-y2k-violet text-sm">
                                    {{ $planet['sign'] ?? '—' }} 
                                    @if(isset($planet['degree']) && is_numeric($planet['degree']))
                                        <span class="text-y2k-blue/90">{{ number_format($planet['degree'], 1) }}°</span>
                                    @endif
                                </span>
                            </div>
                        @empty
                            <p class="text-y2k-violet/80 text-sm italic font-sans">No planetary data available</p>
                        @endforelse
                    </div>
                </div>

                <!-- Houses -->
                <div class="lg:col-span-3 card-y2k animate-fade-in" style="animation-delay: 200ms">
                    <h2 class="text-xl font-subheader mb-4 flex items-center gap-2 text-y2k">
                        <span>🏠</span> Houses
                    </h2>
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3">
                        @for($i = 1; $i <= 12; $i++)
                            @php $house = $chartData['houses'][$i] ?? null; @endphp
                            <div class="p-3 bg-y2k-blue/20 rounded-y2k text-center hover:bg-y2k-blue/30 transition font-subheader">
                                <div class="text-xs text-y2k-violet/80">House {{ $i }}</div>
                                <div class="font-medium text-y2k mt-1">
                                    {{ $house['sign'] ?? '—' }}
                                </div>
                                @if(isset($house['degree']) && is_numeric($house['degree']))
                                    <div class="text-xs text-y2k-blue/90">
                                        {{ number_format($house['degree'], 1) }}°
                                    </div>
                                @endif
                            </div>
                        @endfor
                    </div>
                </div>

                <!-- Aspects -->
                @if(!empty($chartData['aspects']))
                <div class="lg:col-span-3 card-y2k animate-fade-in" style="animation-delay: 300ms">
                    <h2 class="text-xl font-subheader mb-4 flex items-center gap-2 text-y2k">
                        <span>⚡</span> Major Aspects
                    </h2>
                    <div class="space-y-2 max-h-60 overflow-y-auto pr-2 custom-scrollbar">
                        @foreach($chartData['aspects'] as $aspect)
                            @php
                                $aspectColors = [
                                    'conjunction' => 'text-yellow-300',
                                    'opposition' => 'text-red-300',
                                    'trine' => 'text-green-300',
                                    'square' => 'text-orange-300',
                                    'sextile' => 'text-blue-300',
                                ];
                                $color = $aspectColors[strtolower($aspect['type'] ?? '')] ?? 'text-y2k-violet';
                            @endphp
                            <div class="flex items-center justify-between py-2 px-3 bg-y2k-blue/20 rounded-y2k hover:bg-y2k-blue/30 transition font-subheader">
                                <span class="{{ $color }} font-medium">
                                    {{ $aspect['planet1'] ?? '?' }} 
                                    {{ strtoupper($aspect['type'] ?? '?') }} 
                                    {{ $aspect['planet2'] ?? '?' }}
                                </span>
                                @if(isset($aspect['orb']) && is_numeric($aspect['orb']))
                                    <span class="text-xs text-y2k-blue/80">{{ number_format($aspect['orb'], 1) }}° orb</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif

                <!-- Chart Info -->
                @if(!empty($chartData['chart_info']))
                <div class="lg:col-span-3 card-y2k animate-fade-in" style="animation-delay: 400ms">
                    <h3 class="font-subheader text-y2k mb-3">📋 Chart Details</h3>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm font-sans">
                        @if($chartData['chart_info']['location'] ?? null)
                            <div>
                                <span class="text-y2k-violet/80">Location</span>
                                <p class="font-medium text-y2k">{{ $chartData['chart_info']['location'] }}</p>
                            </div>
                        @endif
                        @if($chartData['chart_info']['timezone'] ?? null)
                            <div>
                                <span class="text-y2k-violet/80">Timezone</span>
                                <p class="font-medium text-y2k">{{ $chartData['chart_info']['timezone'] }}</p>
                            </div>
                        @endif
                        @if($chartData['chart_info']['julian_day'] ?? null)
                            <div>
                                <span class="text-y2k-violet/80">Julian Day</span>
                                <p class="font-mono text-y2k">{{ number_format($chartData['chart_info']['julian_day'], 4) }}</p>
                            </div>
                        @endif
                        @if($chartData['chart_info']['sidereal_time'] ?? null)
                            <div>
                                <span class="text-y2k-violet/80">Sidereal Time</span>
                                <p class="font-mono text-y2k">{{ $chartData['chart_info']['sidereal_time'] }}</p>
                            </div>
                        @endif
                    </div>
                </div>
                @endif
            </div>

            <!-- Action Buttons -->
            <div class="mt-8 flex flex-wrap gap-3 justify-center no-print animate-fade-in" style="animation-delay: 500ms">
                <button onclick="window.print()" 
                        class="btn-gradient flex items-center gap-2 rounded-y2k-xl">
                    <span>🖨️</span> <span class="font-subheader">Print / Save PDF</span>
                </button>
                <button onclick="navigator.clipboard.writeText(window.location.href).then(() => alert('Link copied!'))" 
                        class="btn-gradient flex items-center gap-2 rounded-y2k-xl">
                    <span>🔗</span> <span class="font-subheader">Copy Link</span>
                </button>
                <a href="{{ route('birthchart.input') }}" 
                   class="px-6 py-3 border border-y2k-violet/40 text-y2k rounded-y2k-xl hover:bg-y2k-blue/20 transition flex items-center gap-2 font-subheader">
                    <span>↺</span> New Chart
                </a>
            </div>

        @else
            <!-- Error / Empty State -->
            <div class="card-y2k border-red-400/50 text-center animate-fade-in">
                <p class="text-red-200 font-subheader text-lg">⚠️ Could not generate birth chart</p>
                <p class="text-red-300/90 mt-2 font-sans">Please check your input and try again</p>
                <a href="{{ route('birthchart.input') }}" 
                   class="inline-block mt-4 px-6 py-2 bg-red-500/80 text-white rounded-y2k-xl hover:bg-red-500 transition font-subheader">
                    ← Go Back
                </a>
            </div>
        @endif

        <!-- Footer Note -->
        <div class="mt-12 text-center text-xs text-y2k-violet/70 font-sans no-print animate-fade-in" style="animation-delay: 600ms">
            <p>Generated with ✨ • Data processed securely • <a href="#" class="hover:text-y2k transition">Privacy Policy</a></p>
        </div>
    </div>

    {{-- Optional: Add chart rendering library later --}}
</body>
</html>