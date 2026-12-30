<?php

use App\Services\AiTools\AiToolRegistry;
use App\Services\AiTools\JobSearchAgent;
use App\Services\AiTools\RemotiveSearchTool;
use App\Services\AiTools\SourcePageInspectionTool;
use App\Services\JobDiscovery\RemotiveConnector;
use App\Services\OllamaClient;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

beforeEach(function () {
    config()->set('ai.ollama', [
        'base_url' => 'http://ollama.test:11434',
        'chat_path' => '/api/chat',
        'default_model' => 'gemma4-hermes:latest',
        'connect_timeout' => 5,
        'timeout' => 60,
    ]);
    config()->set('ai.tools', [
        'max_iterations' => 4,
        'max_requests' => 6,
        'allowed_domains' => ['remotive.com', 'www.remotive.com'],
    ]);
});

test('the tool registry rejects unknown tools', function () {
    $registry = new AiToolRegistry([
        new SourcePageInspectionTool,
    ]);

    expect(fn () => $registry->execute('unknown_tool', []))
        ->toThrow(InvalidArgumentException::class, 'Unknown tool: unknown_tool');
});

test('the tool registry rejects unexpected and invalid arguments', function () {
    $registry = new AiToolRegistry([
        new SourcePageInspectionTool,
    ]);

    expect(fn () => $registry->execute('inspect_source_page', ['url' => 'https://example.com/job']))
        ->toThrow(InvalidArgumentException::class, 'Domain is not allowlisted.');

    expect(fn () => $registry->execute('inspect_source_page', ['unexpected' => 'value']))
        ->toThrow(InvalidArgumentException::class, 'Missing required argument: url');
});

test('the remotive search tool returns bounded normalized jobs', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://remotive.com/api/remote-jobs*' => Http::response([
            'jobs' => [[
                'id' => 101,
                'url' => 'https://remotive.com/remote-jobs/php-developer-101',
                'title' => 'PHP Developer',
                'company_name' => 'Example Ltd',
                'job_type' => 'full_time',
                'publication_date' => '2026-12-30T10:00:00',
                'candidate_required_location' => 'Worldwide',
                'description' => '<p>Build PHP applications.</p>',
            ]],
        ]),
    ]);

    $tool = new RemotiveSearchTool(new RemotiveConnector);
    $result = $tool->execute([
        'keywords' => ['PHP'],
        'locations' => ['Remote'],
    ]);

    expect($result['source'])->toBe('remotive')
        ->and($result['count'])->toBe(1)
        ->and($result['jobs'][0]['title'])->toBe('PHP Developer');
});

test('the source page inspection tool rejects domains outside the allowlist', function () {
    $tool = new SourcePageInspectionTool;

    expect(fn () => $tool->execute(['url' => 'https://example.com/job']))
        ->toThrow(InvalidArgumentException::class, 'Domain is not allowlisted.');
});

test('the source page inspection tool bounds fetched text', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://remotive.com/remote-jobs/*' => Http::response(
            '<html><body><h1>PHP Developer</h1>'.str_repeat(' information ', 3000).'</body></html>',
            200,
            ['Content-Type' => 'text/html'],
        ),
    ]);

    $result = (new SourcePageInspectionTool)->execute([
        'url' => 'https://remotive.com/remote-jobs/php-developer',
    ]);

    expect($result['url'])->toBe('https://remotive.com/remote-jobs/php-developer')
        ->and(mb_strlen($result['text']))->toBeLessThanOrEqual(20000)
        ->and($result['truncated'])->toBeTrue();
});

test('the agent executes a tool call and feeds the result back', function () {
    Http::preventStrayRequests();
    Http::fake([
        'http://ollama.test:11434/api/tags' => Http::response([
            'models' => [['name' => 'gemma4-hermes:latest']],
        ]),
        'http://ollama.test:11434/api/chat' => Http::sequence()
            ->push([
                'message' => [
                    'role' => 'assistant',
                    'tool_calls' => [[
                        'function' => [
                            'name' => 'remotive_search',
                            'arguments' => ['keywords' => ['PHP'], 'locations' => ['Remote']],
                        ],
                    ]],
                ],
            ])
            ->push([
                'message' => [
                    'role' => 'assistant',
                    'content' => 'I found one PHP remote job.',
                ],
            ]),
        'https://remotive.com/api/remote-jobs*' => Http::response([
            'jobs' => [[
                'id' => 202,
                'url' => 'https://remotive.com/remote-jobs/php-developer-202',
                'title' => 'PHP Developer',
                'company_name' => 'Example Ltd',
                'job_type' => 'full_time',
                'candidate_required_location' => 'Worldwide',
                'description' => '<p>Build PHP applications.</p>',
            ]],
        ]),
    ]);

    $registry = new AiToolRegistry([
        new RemotiveSearchTool(new RemotiveConnector),
        new SourcePageInspectionTool,
    ]);

    $result = (new JobSearchAgent(new OllamaClient, $registry))->run([
        'keywords' => ['PHP'],
        'locations' => ['Remote'],
    ]);

    expect($result['status'])->toBe('completed')
        ->and($result['message'])->toBe('I found one PHP remote job.')
        ->and($result['iterations'])->toBe(2)
        ->and($result['tool_calls'])->toHaveCount(1)
        ->and($result['tool_calls'][0]['tool'])->toBe('remotive_search')
        ->and($result['tool_calls'][0]['ok'])->toBeTrue();
});

test('the agent stops safely at the iteration limit', function () {
    config()->set('ai.tools.max_iterations', 2);
    config()->set('ai.tools.max_requests', 4);

    Http::preventStrayRequests();
    Http::fake([
        'http://ollama.test:11434/api/tags' => Http::response([
            'models' => [['name' => 'gemma4-hermes:latest']],
        ]),
        'http://ollama.test:11434/api/chat' => Http::response([
            'message' => [
                'role' => 'assistant',
                'tool_calls' => [[
                    'function' => [
                        'name' => 'remotive_search',
                        'arguments' => ['keywords' => ['PHP'], 'locations' => ['Remote']],
                    ],
                ]],
            ],
        ]),
        'https://remotive.com/api/remote-jobs*' => Http::response(['jobs' => []]),
    ]);

    $registry = new AiToolRegistry([
        new RemotiveSearchTool(new RemotiveConnector),
        new SourcePageInspectionTool,
    ]);

    expect(fn () => (new JobSearchAgent(new OllamaClient, $registry))->run([
        'keywords' => ['PHP'],
        'locations' => ['Remote'],
    ]))->toThrow(RuntimeException::class, 'AI tool iteration limit reached.');
});
