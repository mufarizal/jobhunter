<?php

use App\Services\AiGatewayClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

test('the ai gateway client sends configured bearer authentication', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://gateway.example.test/v1/generate' => Http::response([
            'response' => 'Jawaban uji',
        ]),
    ]);

    config()->set('ai.gateway', [
        'base_url' => 'https://gateway.example.test',
        'generate_path' => '/v1/generate',
        'api_key' => 'test-api-key',
        'connect_timeout' => 5,
        'timeout' => 60,
    ]);

    $result = app(AiGatewayClient::class)->generate(
        'Kembalikan jawaban uji.',
        'Jawab singkat dalam bahasa Indonesia.',
    );

    expect($result)->toBe(['response' => 'Jawaban uji']);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://gateway.example.test/v1/generate'
        && $request->hasHeader('Authorization', 'Bearer test-api-key')
        && $request->data()['prompt'] === 'Kembalikan jawaban uji.'
    );
});

test('the ai gateway client rejects a missing configuration', function () {
    config()->set('ai.gateway.base_url', '');
    config()->set('ai.gateway.api_key', '');

    expect(fn () => app(AiGatewayClient::class)->generate('test'))
        ->toThrow(RuntimeException::class, 'AI gateway base URL or API key is not configured.');
});

test('the ai gateway client reports connection failures safely', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://gateway.example.test/v1/generate' => Http::failedConnection(),
    ]);

    config()->set('ai.gateway', [
        'base_url' => 'https://gateway.example.test',
        'generate_path' => '/v1/generate',
        'api_key' => 'test-api-key',
        'connect_timeout' => 5,
        'timeout' => 60,
    ]);

    expect(fn () => app(AiGatewayClient::class)->generate('test'))
        ->toThrow(RuntimeException::class, 'AI gateway is unavailable or timed out.');
});
