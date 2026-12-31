<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

#[Signature('backup:create')]
#[Description('Create a private PostgreSQL backup')]
class CreateDatabaseBackup extends Command
{
    public function handle(): int
    {
        if (config('database.default') !== 'pgsql') {
            throw new RuntimeException('Database backups currently support PostgreSQL only.');
        }

        $directory = Storage::disk('backups')->path('');
        if (! is_dir($directory)) {
            mkdir($directory, 0700, true);
        }

        $filename = 'jobhunter-'.now()->format('Y-m-d-His').'.dump';
        $path = rtrim($directory, '/').'/'.$filename;
        $connection = config('database.connections.pgsql');

        $result = Process::timeout(300)
            ->env([
                'PGPASSWORD' => (string) ($connection['password'] ?? ''),
            ])
            ->run([
                'pg_dump',
                '--format=custom',
                '--host='.$connection['host'],
                '--port='.$connection['port'],
                '--username='.$connection['username'],
                '--dbname='.$connection['database'],
                '--file='.$path,
            ]);

        if (! $result->successful()) {
            Log::error('Database backup failed', [
                'filename' => $filename,
                'exit_code' => $result->exitCode(),
            ]);

            $this->error('Database backup failed.');

            return self::FAILURE;
        }

        Log::info('Database backup created', [
            'filename' => $filename,
            'database' => $connection['database'],
        ]);

        $this->info("Backup created: {$filename}");

        return self::SUCCESS;
    }
}
