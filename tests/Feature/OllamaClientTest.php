<?php

use App\Services\OllamaClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

beforeEach(function () {
    config()->set('ai.ollama', [
        'base_url' => 'http://ollama.test:11434',
        'chat_path' => '/api/chat',
        'default_model' => 'gemma4-hermes:latest',
        'connect_timeout' => 5,
        'timeout' => 60,
    ]);
});

test('it reads models from the ollama tags endpoint', function () {
    Http::preventStrayRequests();
    Http::fake([
        'http://ollama.test:11434/api/tags' => Http::response([
            'models' => [
                ['name' => 'gemma4-hermes:latest'],
                ['name' => 'qwen2.5:3b'],
            ],
        ]),
    ]);

    expect(app(OllamaClient::class)->availableModels())
        ->toBe(['gemma4-hermes:latest', 'qwen2.5:3b']);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://ollama.test:11434/api/tags'
        && $request->method() === 'GET'
    );
});

test('it sends chat requests to the ollama chat endpoint', function () {
    Http::preventStrayRequests();
    Http::fake([
        'http://ollama.test:11434/api/tags' => Http::response([
            'models' => [['name' => 'gemma4-hermes:latest']],
        ]),
        'http://ollama.test:11434/api/chat' => Http::response([
            'message' => ['role' => 'assistant', 'content' => 'Jawaban uji'],
        ]),
    ]);

    $result = app(OllamaClient::class)->chat(
        'Kembalikan jawaban uji.',
        'gemma4-hermes:latest',
        'Jawab singkat dalam bahasa Indonesia.',
    );

    expect($result)->toBe([
        'message' => ['role' => 'assistant', 'content' => 'Jawaban uji'],
    ]);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://ollama.test:11434/api/chat'
        && $request->method() === 'POST'
        && $request->data()['model'] === 'gemma4-hermes:latest'
        && $request->data()['stream'] === false
    );
});

test('it reports an unavailable ollama model', function () {
    Http::preventStrayRequests();
    Http::fake([
        'http://ollama.test:11434/api/tags' => Http::response([
            'models' => [['name' => 'qwen2.5:3b']],
        ]),
    ]);

    expect(fn () => app(OllamaClient::class)->resolveModel('gemma4:12b'))
        ->toThrow(RuntimeException::class, "Ollama model 'gemma4:12b' is unavailable.");
});

test('it reports unavailable ollama service as false', function () {
    Http::preventStrayRequests();
    Http::fake([
        'http://ollama.test:11434/api/tags' => Http::failedConnection(),
    ]);

    expect(app(OllamaClient::class)->isAvailable())->toBeFalse();
});

test('it selects the configured default from models observed on the ollama server', function () {
    Http::preventStrayRequests();
    Http::fake([
        'http://ollama.test:11434/api/tags' => Http::response([
            'models' => [
                ['name' => 'gemma4-hermes:latest'],
                ['name' => 'gemma4:latest'],
                ['name' => 'gemma4:12b'],
                ['name' => 'gemma4-gpu:latest'],
                ['name' => 'qwen2.5:3b'],
                ['name' => 'qwen3.5:0.8b'],
            ],
        ]),
    ]);

    expect(app(OllamaClient::class)->resolveModel())->toBe('gemma4-hermes:latest');
});
