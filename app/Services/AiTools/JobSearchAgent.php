<?php

namespace App\Services\AiTools;

use App\Services\OllamaClient;
use InvalidArgumentException;
use RuntimeException;

class JobSearchAgent
{
    public function __construct(
        private readonly OllamaClient $ollama,
        private readonly AiToolRegistry $registry,
    ) {}

    /**
     * @param  array<string, mixed>  $preferences
     * @return array<string, mixed>
     */
    public function run(array $preferences, ?string $model = null): array
    {
        $maxIterations = max(1, min(8, (int) config('ai.tools.max_iterations', 4)));
        $maxRequests = max(1, min(20, (int) config('ai.tools.max_requests', 6)));
        $requestCount = 0;
        $allToolResults = [];

        $messages = [
            [
                'role' => 'system',
                'content' => 'You are a job discovery assistant. Use only the provided tools. Never claim that an application was submitted. Use evidence from tool results and clearly label unknown information.',
            ],
            [
                'role' => 'user',
                'content' => 'Find jobs matching these preferences: '.json_encode($preferences, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ],
        ];

        for ($iteration = 0; $iteration < $maxIterations; $iteration++) {
            $requestCount++;

            if ($requestCount > $maxRequests) {
                throw new RuntimeException('AI tool request limit reached.');
            }

            $response = $this->ollama->chatMessages(
                $messages,
                $this->registry->definitions(),
                $model,
            );

            $toolCalls = $response['message']['tool_calls'] ?? [];

            if (! is_array($toolCalls) || $toolCalls === []) {
                return [
                    'status' => 'completed',
                    'message' => $response['message']['content'] ?? null,
                    'iterations' => $iteration + 1,
                    'tool_calls' => $allToolResults,
                ];
            }

            $messages[] = $response['message'];
            $toolResults = [];

            foreach ($toolCalls as $toolCall) {
                $requestCount++;

                if ($requestCount > $maxRequests) {
                    throw new RuntimeException('AI tool request limit reached.');
                }

                $function = $toolCall['function'] ?? [];
                $name = $function['name'] ?? '';
                $arguments = $function['arguments'] ?? [];

                if (! is_string($name) || $name === '') {
                    throw new InvalidArgumentException('AI returned an invalid tool call.');
                }

                try {
                    $result = $this->registry->execute($name, $arguments);
                    $toolResults[] = [
                        'tool' => $name,
                        'ok' => true,
                        'result' => $result,
                    ];
                    $messages[] = [
                        'role' => 'tool',
                        'tool_name' => $name,
                        'content' => json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    ];
                } catch (\Throwable $exception) {
                    $toolResults[] = [
                        'tool' => $name,
                        'ok' => false,
                        'error' => $exception->getMessage(),
                    ];
                    $messages[] = [
                        'role' => 'tool',
                        'tool_name' => $name,
                        'content' => json_encode([
                            'ok' => false,
                            'error' => $exception->getMessage(),
                        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    ];
                }
            }

            $allToolResults = [...$allToolResults, ...$toolResults];
        }

        throw new RuntimeException('AI tool iteration limit reached.');
    }
}
