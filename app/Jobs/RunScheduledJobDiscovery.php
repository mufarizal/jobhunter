<?php

namespace App\Jobs;

use App\Models\JobSource;
use App\Models\SearchKeyword;
use App\Models\SearchLocation;
use App\Models\SearchRun;
use App\Services\JobDiscovery\JobListingImportService;
use App\Services\JobDiscovery\RemotiveConnector;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class RunScheduledJobDiscovery implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [30, 120];

    public int $timeout = 120;

    public function __construct(public int $userId, public int $searchRunId) {}

    public function uniqueId(): string
    {
        return 'job-discovery-'.$this->userId.'-'.$this->searchRunId;
    }

    public function handle(RemotiveConnector $connector, JobListingImportService $importer): void
    {
        $run = SearchRun::findOrFail($this->searchRunId);
        $run->update(['status' => 'running']);

        try {
            $keywords = SearchKeyword::query()
                ->where('user_id', $this->userId)
                ->where('is_active', true)
                ->pluck('keyword')
                ->all();
            $locations = SearchLocation::query()
                ->where('user_id', $this->userId)
                ->where('is_active', true)
                ->pluck('location')
                ->all();

            $source = JobSource::query()->firstOrCreate(
                ['name' => 'Remotive', 'type' => 'remotive_public_api'],
                [
                    'is_enabled' => true,
                    'configuration' => [
                        'base_url' => 'https://remotive.com/api/remote-jobs',
                        'limit' => 100,
                    ],
                ],
            );

            $jobs = $connector->search($keywords, $locations);
            $resultCount = $importer->import($source, $jobs);

            $run->update([
                'finished_at' => now(),
                'status' => 'completed',
                'result_count' => $resultCount,
                'error_summary' => null,
            ]);
        } catch (Throwable $exception) {
            $run->update([
                'finished_at' => now(),
                'status' => 'failed',
                'error_summary' => mb_substr($exception->getMessage(), 0, 500),
            ]);

            throw $exception;
        }
    }

    public function failed(?Throwable $exception): void
    {
        SearchRun::query()->whereKey($this->searchRunId)->update([
            'finished_at' => now(),
            'status' => 'failed',
            'error_summary' => mb_substr($exception?->getMessage() ?: 'Discovery job failed.', 0, 500),
        ]);
    }
}
