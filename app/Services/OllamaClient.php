<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OllamaClient
{
    /**
     * @param  array<int, array<string, mixed>>  $messages
     * @param  array<int, array<string, mixed>>  $tools
     */
    public function chatMessages(array $messages, array $tools = [], ?string $model = null): mixed
    {
        $payload = [
            'model' => $this->resolveModel($model),
            'messages' => $messages,
            'stream' => false,
        ];

        if ($tools !== []) {
            $payload['tools'] = $tools;
        }

        try {
            $response = $this->http()->post(
                $this->url((string) config('ai.ollama.chat_path', '/api/chat')),
                $payload,
            );
        } catch (ConnectionException) {
            throw new RuntimeException('Ollama is unavailable or timed out.');
        }

        if (! $response->successful()) {
            throw new RuntimeException('Ollama chat returned HTTP '.$response->status());
        }

        return $response->json();
    }

    public function tags(): array
    {
        try {
            $response = $this->http()->get($this->url('/api/tags'));
        } catch (ConnectionException) {
            throw new RuntimeException('Ollama is unavailable or timed out.');
        }

        if (! $response->successful()) {
            throw new RuntimeException('Ollama returned HTTP '.$response->status());
        }

        $models = $response->json('models');

        return is_array($models) ? $models : [];
    }

    public function chat(string $prompt, ?string $model = null, ?string $systemPrompt = null): mixed
    {
        $messages = [];

        if ($systemPrompt !== null && $systemPrompt !== '') {
            $messages[] = ['role' => 'system', 'content' => $systemPrompt];
        }

        $messages[] = ['role' => 'user', 'content' => $prompt];

        $payload = [
            'model' => $this->resolveModel($model),
            'messages' => $messages,
            'stream' => false,
        ];

        try {
            $response = $this->http()->post($this->url((string) config('ai.ollama.chat_path', '/api/chat')), $payload);
        } catch (ConnectionException) {
            throw new RuntimeException('Ollama is unavailable or timed out.');
        }

        if (! $response->successful()) {
            throw new RuntimeException('Ollama chat returned HTTP '.$response->status());
        }

        return $response->json();
    }

    public function availableModels(): array
    {
        return array_values(array_filter(array_map(
            fn (array $model): ?string => isset($model['name']) ? (string) $model['name'] : null,
            $this->tags(),
        )));
    }

    public function resolveModel(?string $requestedModel = null): string
    {
        $configured = (string) config('ai.ollama.default_model', 'gemma4-hermes:latest');
        $model = $requestedModel ?: $configured;

        $available = $this->availableModels();

        if ($available !== [] && ! in_array($model, $available, true)) {
            throw new RuntimeException("Ollama model '{$model}' is unavailable.");
        }

        return $model;
    }

    public function isAvailable(): bool
    {
        try {
            $this->tags();

            return true;
        } catch (ConnectionException|RuntimeException|RequestException) {
            return false;
        }
    }

    private function url(string $path): string
    {
        $baseUrl = rtrim((string) config('ai.ollama.base_url', 'http://localhost:11434'), '/');

        return $baseUrl.'/'.ltrim($path, '/');
    }

    private function http(): PendingRequest
    {
        return Http::connectTimeout((int) config('ai.ollama.connect_timeout', 5))
            ->timeout((int) config('ai.ollama.timeout', 60));
    }
}
