<?php

use App\Services\AstrologyService;

function birthChartErrorPayload(): array
{
    return [
        'birthdate' => '1995-08-17',
        'birthtime' => '13:45',
        'birthplace' => 'Vienna, Austria',
        'timezone' => 'Europe/Vienna',
    ];
}

function bindFailingBirthChartService(): void
{
    app()->instance(AstrologyService::class, new class extends AstrologyService {
        public function getBirthChart(array $data): array
        {
            throw new RuntimeException('API exploded with secrets');
        }
    });
}

test('birth chart form errors stay generic for users', function () {
    bindFailingBirthChartService();

    $response = $this->from(route('birthchart.input'))
        ->withServerVariables(['REMOTE_ADDR' => '203.0.113.11'])
        ->post(route('birthchart.generate'), birthChartErrorPayload());

    $response
        ->assertRedirect(route('birthchart.input'))
        ->assertSessionHas('error', 'We could not generate your birth chart right now. Please try again later.');
});

test('birth chart api errors stay generic for clients', function () {
    bindFailingBirthChartService();

    $response = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.12'])
        ->postJson(route('birthchart.api'), birthChartErrorPayload());

    $response
        ->assertStatus(500)
        ->assertJson([
            'success' => false,
            'error' => 'Unable to generate chart right now.',
        ]);

    expect($response->json('error'))->not->toContain('API exploded with secrets');
});
