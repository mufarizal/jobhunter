<?php

use App\Services\JobDiscovery\RemotiveConnector;
use App\Services\OllamaClient;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use RuntimeException;

test('health endpoint is reachable', function () {
    $this->get('/up')->assertOk();
});

test('remotive connector handles a server failure explicitly', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://remotive.com/api/remote-jobs*' => Http::response(['error' => 'down'], 503),
    ]);

    expect(fn () => app(RemotiveConnector::class)->search([], []))
        ->toThrow(RuntimeException::class, 'Remotive returned HTTP 503');
});

test('ollama unavailable state is handled explicitly', function () {
    Http::preventStrayRequests();
    Http::fake([
        'http://ollama.test:11434/api/tags' => Http::failedConnection(),
    ]);
    config()->set('ai.ollama.base_url', 'http://ollama.test:11434');

    expect(app(OllamaClient::class)->isAvailable())->toBeFalse();
});

test('database backup command handles process success and failure', function () {
    config()->set('database.default', 'pgsql');
    config()->set('database.connections.pgsql', [
        'host' => '127.0.0.1',
        'port' => '5432',
        'database' => 'jobhunter_test',
        'username' => 'postgres',
        'password' => 'test-only',
    ]);

    Process::fake([
        '*' => Process::result(exitCode: 0),
    ]);

    expect(Artisan::call('backup:create'))->toBe(0);

    Process::fake([
        '*' => Process::result(exitCode: 1, errorOutput: 'backup failed'),
    ]);

    expect(Artisan::call('backup:create'))->toBe(1);
});
