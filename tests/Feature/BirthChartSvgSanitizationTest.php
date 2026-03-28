<?php

use App\Services\AstrologyService;
use Illuminate\Support\Facades\Http;

test('svg chart wheel keeps harmless svg markup after sanitization', function () {
    Http::fake([
        '*' => Http::response([
            'svg_content' => '<svg xmlns="http://www.w3.org/2000/svg"><circle cx="10" cy="10" r="5" /></svg>',
        ], 200),
    ]);

    $svg = app(AstrologyService::class)->getSvgChartWheel(['_raw' => ['planets' => []]]);

    expect($svg)->toBeString()
        ->toContain('<svg')
        ->toContain('<circle')
        ->not->toContain('<?xml');
});

test('svg chart wheel strips active content during sanitization', function () {
    Http::fake([
        '*' => Http::response([
            'svg_content' => '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><script>alert(1)</script><foreignObject><div>bad</div></foreignObject><circle cx="10" cy="10" r="5" /></svg>',
        ], 200),
    ]);

    $svg = app(AstrologyService::class)->getSvgChartWheel(['_raw' => ['planets' => []]]);

    expect($svg)->toBeString()
        ->toContain('<svg')
        ->toContain('<circle')
        ->not->toContain('onload')
        ->not->toContain('<script')
        ->not->toContain('javascript:');

    expect(strtolower($svg))->not->toContain('foreignobject');
});
