<?php

return [
    'gateway' => [
        'base_url' => env('AI_GATEWAY_BASE_URL'),
        'generate_path' => env('AI_GATEWAY_GENERATE_PATH', '/v1/generate'),
        'api_key' => env('AI_GATEWAY_API_KEY'),
        'connect_timeout' => (int) env('AI_GATEWAY_CONNECT_TIMEOUT', 5),
        'timeout' => (int) env('AI_GATEWAY_TIMEOUT', 60),
    ],
    'ollama' => [
        'base_url' => env('OLLAMA_BASE_URL', 'http://localhost:11434'),
        'chat_path' => env('OLLAMA_CHAT_PATH', '/api/chat'),
        'default_model' => env('OLLAMA_DEFAULT_MODEL', 'gemma4-hermes:latest'),
        'connect_timeout' => (int) env('OLLAMA_CONNECT_TIMEOUT', 5),
        'timeout' => (int) env('OLLAMA_TIMEOUT', 60),
    ],
    'tools' => [
        'max_iterations' => (int) env('AI_TOOL_MAX_ITERATIONS', 4),
        'max_requests' => (int) env('AI_TOOL_MAX_REQUESTS', 6),
        'allowed_domains' => ['remotive.com', 'www.remotive.com'],
    ],
];
