<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AiGatewayClient
{
    public function generate(string $prompt, ?string $systemPrompt = null): mixed
    {
        $baseUrl = rtrim((string) config('ai.gateway.base_url'), '/');
        $apiKey = (string) config('ai.gateway.api_key');
        $path = '/'.ltrim((string) config('ai.gateway.generate_path', '/v1/generate'), '/');

        if ($baseUrl === '' || $apiKey === '') {
            throw new RuntimeException('AI gateway base URL or API key is not configured.');
        }

        $payload = ['prompt' => $prompt];

        if ($systemPrompt !== null) {
            $payload['system_prompt'] = $systemPrompt;
        }

        try {
            $response = $this->http()
                ->withToken($apiKey)
                ->acceptJson()
                ->post($baseUrl.$path, $payload);
        } catch (ConnectionException) {
            throw new RuntimeException('AI gateway is unavailable or timed out.');
        }

        if (! $response->successful()) {
            throw new RuntimeException('AI gateway returned HTTP '.$response->status());
        }

        return $response->json();
    }

    public function isConfigured(): bool
    {
        return config('ai.gateway.base_url') !== null
            && config('ai.gateway.api_key') !== null
            && config('ai.gateway.base_url') !== ''
            && config('ai.gateway.api_key') !== '';
    }

    private function http(): PendingRequest
    {
        return Http::connectTimeout((int) config('ai.gateway.connect_timeout', 5))
            ->timeout((int) config('ai.gateway.timeout', 60));
    }
}
