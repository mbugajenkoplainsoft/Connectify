<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Your personalized natal birth chart">
    <title>Your Birth Chart • {{ config('app.name', 'Starluck') }}</title>
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <style>
        /* Print-friendly styles */
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; }
            .chart-container { box-shadow: none !important; border: 1px solid #eee !important; }
        }
    </style>
    
    <script>
        // Handle window close if opened via popup with no data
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
<body class="bg-y2k-gradient min-h-screen font-sans">
    <div class="max-w-6xl mx-auto px-4 py-8">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8 pb-6 border-b">
            <div>
                <h1 class="text-3xl font-header text-y2k">🌟 Your Natal Chart</h1>
                @if(isset($input))
                <p class="text-y2k-pink mt-1">
                    <span class="font-medium">{{ $input['birthplace'] }}</span> 
                    • {{ \Carbon\Carbon::parse($input['birthdate'])->format('F j, Y') }}
                    • {{ $input['birthtime'] }}
                    @if(!empty($input['timezone']))
                        • {{ $input['timezone'] }}
                    @endif
                </p>
                @endif
            </div>
            <div class="flex items-center gap-3 no-print">
                <a href="{{ route('birthchart.input') }}" 
                   class="px-4 py-2 text-y2k-pink hover:text-y2k font-medium transition flex items-center gap-1">
                    ← New Chart
                </a>
            </div>
        </div>

        @if(!empty($chartData))
            <!-- Chart Display Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- Chart Wheel / Visualization Area -->
                <div class="lg:col-span-2 bg-y2k-blue/10 rounded-xl shadow-y2k-glow p-6 chart-container">
                    <h2 class="text-xl font-subheader mb-4 flex items-center gap-2 text-y2k">
                        <span>🔮</span> Chart Wheel
                    </h2>
                    <div id="chart-wheel" class="aspect-square bg-y2k-gradient rounded-lg flex flex-col items-center justify-center border-2 border-dashed border-y2k">
                        <!-- Placeholder for SVG/Canvas chart rendering -->
                        <div class="text-center p-4">
                            <p class="text-y2k-violet mb-2">Birth chart visualization</p>
                            <p class="text-xs text-y2k-blue">[Chart rendering integration pending]</p>
                        </div>
                        
                        {{-- Debug panel for local development --}}
                        @if(app()->environment('local') || request()->has('debug'))
                            <details class="mt-4 w-full max-w-md">
                                <summary class="cursor-pointer text-sm text-y2k hover:text-y2k-pink font-medium">
                                    🔍 Show Raw API Response (Debug)
                                </summary>
                                <pre class="mt-2 p-3 bg-y2k-blue text-green-400 text-xs rounded overflow-auto max-h-64">
{{ json_encode($chartData['_raw'] ?? $chartData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}
                                </pre>
                            </details>
                        @endif
                    </div>
                </div>

                <!-- Planetary Positions -->
                <div class="bg-y2k-blue/10 rounded-xl shadow-y2k-glow p-6">
                    <h2 class="text-xl font-subheader mb-4 flex items-center gap-2 text-y2k">
                        <span>☿</span> Planets
                    </h2>
                    <div class="space-y-2 max-h-80 overflow-y-auto pr-2">
                        @php $planets = $chartData['planets'] ?? []; @endphp
                        @forelse($planets as $planet)
                            <div class="flex justify-between items-center py-2 px-3 bg-y2k-blue/10 rounded-lg hover:bg-y2k-blue/20 transition">
                                <span class="font-medium text-y2k">
                                    {{ $planet['name'] ?? '—' }}
                                    @if(!empty($planet['retrograde']))
                                        <span class="text-xs text-red-500" title="Retrograde">℞</span>
                    @endif
                                </span>
                                <span class="text-y2k-violet text-sm">
                                    {{ $planet['sign'] ?? '—' }} 
                                    @if(isset($planet['degree']) && is_numeric($planet['degree']))
                                        <span class="text-y2k-blue">{{ number_format($planet['degree'], 1) }}°</span>
                                    @endif
                                </span>
                            </div>
                        @empty
                            <p class="text-y2k-violet text-sm italic">No planetary data available</p>
                        @endforelse
                    </div>
                </div>

                <!-- Houses -->
                <div class="lg:col-span-3 bg-y2k-blue/10 rounded-xl shadow-y2k-glow p-6">
                    <h2 class="text-xl font-subheader mb-4 flex items-center gap-2 text-y2k">
                        <span>🏠</span> Houses
                    </h2>
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3">
                        @for($i = 1; $i <= 12; $i++)
                            @php
                                $house = $chartData['houses'][$i] ?? null;
                            @endphp
                            <div class="p-3 bg-y2k-blue/10 rounded-lg text-center hover:bg-y2k-blue/20 transition">
                                <div class="text-xs text-y2k-violet font-medium">House {{ $i }}</div>
                                <div class="font-semibold text-y2k mt-1">
                                    {{ $house['sign'] ?? '—' }}
                                </div>
                                @if(isset($house['degree']) && is_numeric($house['degree']))
                                    <div class="text-xs text-y2k-blue">
                                        {{ number_format($house['degree'], 1) }}°
                                    </div>
                                @endif
                            </div>
                        @endfor
                    </div>
                </div>

                <!-- Aspects (if available) -->
                @if(!empty($chartData['aspects']))
                <div class="lg:col-span-3 bg-y2k-blue/10 rounded-xl shadow-y2k-glow p-6">
                    <h2 class="text-xl font-subheader mb-4 flex items-center gap-2 text-y2k">
                        <span>⚡</span> Major Aspects
                    </h2>
                    <div class="space-y-2 max-h-60 overflow-y-auto pr-2">
                        @foreach($chartData['aspects'] as $aspect)
                            @php
                                $aspectColors = [
                                    'conjunction' => 'text-yellow-600',
                                    'opposition' => 'text-red-600',
                                    'trine' => 'text-green-600',
                                    'square' => 'text-orange-600',
                                    'sextile' => 'text-blue-600',
                                ];
                                $color = $aspectColors[strtolower($aspect['type'] ?? '')] ?? 'text-y2k-violet';
                            @endphp
                            <div class="flex items-center justify-between py-2 px-3 bg-y2k-blue/10 rounded hover:bg-y2k-blue/20 transition">
                                <span class="{{ $color }} font-medium">
                                    {{ $aspect['planet1'] ?? '?' }} 
                                    {{ strtoupper($aspect['type'] ?? '?') }} 
                                    {{ $aspect['planet2'] ?? '?' }}
                                </span>
                                @if(isset($aspect['orb']) && is_numeric($aspect['orb']))
                                    <span class="text-xs text-y2k-blue">{{ number_format($aspect['orb'], 1) }}° orb</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif

                <!-- Chart Info -->
                @if(!empty($chartData['chart_info']))
                <div class="lg:col-span-3 bg-y2k-blue/10 rounded-xl p-6 border border-y2k-blue">
                    <h3 class="font-semibold text-y2k mb-3">📋 Chart Details</h3>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                        @if($chartData['chart_info']['location'] ?? null)
                            <div>
                                <span class="text-y2k-violet">Location</span>
                                <p class="font-medium text-y2k">{{ $chartData['chart_info']['location'] }}</p>
                            </div>
                        @endif
                        @if($chartData['chart_info']['timezone'] ?? null)
                            <div>
                                <span class="text-y2k-violet">Timezone</span>
                                <p class="font-medium text-y2k">{{ $chartData['chart_info']['timezone'] }}</p>
                            </div>
                        @endif
                        @if($chartData['chart_info']['julian_day'] ?? null)
                            <div>
                                <span class="text-y2k-violet">Julian Day</span>
                                <p class="font-mono text-y2k">{{ number_format($chartData['chart_info']['julian_day'], 4) }}</p>
                            </div>
                        @endif
                        @if($chartData['chart_info']['sidereal_time'] ?? null)
                            <div>
                                <span class="text-y2k-violet">Sidereal Time</span>
                                <p class="font-mono text-y2k">{{ $chartData['chart_info']['sidereal_time'] }}</p>
                            </div>
                        @endif
                    </div>
                </div>
                @endif
            </div>

            <!-- Action Buttons -->
            <div class="mt-8 flex flex-wrap gap-3 justify-center no-print">
                <button onclick="window.print()" 
                        class="px-6 py-3 bg-y2k-blue text-white rounded-lg hover:bg-y2k-pink transition flex items-center gap-2">
                    <span>🖨️</span> Print / Save PDF
                </button>
                <button onclick="navigator.clipboard.writeText(window.location.href).then(() => alert('Link copied!'))" 
                        class="px-6 py-3 bg-y2k text-white rounded-lg hover:bg-y2k-pink transition flex items-center gap-2">
                    <span>🔗</span> Copy Link
                </button>
                <a href="{{ route('birthchart.input') }}" 
                   class="px-6 py-3 border border-y2k text-y2k rounded-lg hover:bg-y2k-blue/5 transition flex items-center gap-2">
                    <span>↺</span> New Chart
                </a>
            </div>

        @else
            <!-- Error / Empty State -->
            <div class="bg-red-100 border border-red-300 rounded-xl p-8 text-center">
                <p class="text-red-700 font-medium text-lg">⚠️ Could not generate birth chart</p>
                <p class="text-red-600 mt-2">Please check your input and try again</p>
                <a href="{{ route('birthchart.input') }}" 
                   class="inline-block mt-4 px-6 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition font-medium">
                    ← Go Back
                </a>
            </div>
        @endif

        <!-- Footer Note -->
        <div class="mt-12 text-center text-xs text-y2k-violet no-print">
            <p>Generated with ✨ • Data processed securely • <a href="#" class="hover:text-y2k">Privacy Policy</a></p>
        </div>
    </div>

    {{-- Optional: Add chart rendering library later --}}
    {{-- <script src="https://cdn.jsdelivr.net/npm/astro-chart-js@latest"></script> --}}
</body>
</html>