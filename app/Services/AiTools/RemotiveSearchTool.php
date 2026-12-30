<?php

namespace App\Services\AiTools;

use App\Contracts\AiTool;
use App\Services\JobDiscovery\RemotiveConnector;

class RemotiveSearchTool implements AiTool
{
    public function __construct(private readonly RemotiveConnector $connector) {}

    public function name(): string
    {
        return 'remotive_search';
    }

    public function description(): string
    {
        return 'Search permitted public Remotive job listings using keywords and locations.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'keywords' => [
                    'type' => 'array',
                    'items' => ['type' => 'string'],
                    'maxItems' => 8,
                ],
                'locations' => [
                    'type' => 'array',
                    'items' => ['type' => 'string'],
                    'maxItems' => 5,
                ],
            ],
            'required' => [],
            'additionalProperties' => false,
        ];
    }

    public function execute(array $arguments): array
    {
        $jobs = $this->connector->search(
            $arguments['keywords'] ?? [],
            $arguments['locations'] ?? [],
        );

        return [
            'source' => 'remotive',
            'count' => count($jobs),
            'jobs' => array_slice($jobs, 0, 20),
        ];
    }
}
