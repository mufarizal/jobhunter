<?php

namespace App\Jobs;

use App\Contracts\JobSourceConnector;
use App\Models\JobSource;
use App\Models\SearchKeyword;
use App\Models\SearchLocation;
use App\Models\SearchRun;
use App\Models\UserPreference;
use App\Services\JobDiscovery\ArbeitnowConnector;
use App\Services\JobDiscovery\JobicyConnector;
use App\Services\JobDiscovery\JobListingImportService;
use App\Services\JobDiscovery\RemoteOkConnector;
use App\Services\JobDiscovery\RemotiveConnector;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use RuntimeException;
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

    public function handle(
        RemotiveConnector $remotive,
        JobicyConnector $jobicy,
        ArbeitnowConnector $arbeitnow,
        RemoteOkConnector $remoteOk,
        JobListingImportService $importer,
    ): void {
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
            $workPreferences = UserPreference::query()
                ->where('user_id', $this->userId)
                ->first()
                ?->work_preferences ?? [];
            $resultCount = 0;
            $enabledSources = 0;
            $successfulSources = 0;
            $failures = [];

            foreach ([$remotive, $jobicy, $arbeitnow, $remoteOk] as $connector) {
                $source = $this->sourceFor($connector);

                if (! $source->is_enabled) {
                    continue;
                }

                $enabledSources++;

                try {
                    $jobs = $connector->search($keywords, $locations, $workPreferences);
                    $resultCount += $importer->import($source, $jobs);
                    $successfulSources++;
                } catch (Throwable $exception) {
                    $failures[] = $source->name.': '.$exception->getMessage();
                    Log::warning('Job discovery source failed', [
                        'source' => $source->name,
                        'message' => $exception->getMessage(),
                    ]);
                }
            }

            if ($enabledSources === 0) {
                throw new RuntimeException('No job source is enabled for discovery.');
            }

            if ($successfulSources === 0) {
                throw new RuntimeException('All enabled job sources failed: '.implode('; ', $failures));
            }

            $run->update([
                'finished_at' => now(),
                'status' => 'completed',
                'result_count' => $resultCount,
                'error_summary' => $failures === []
                    ? null
                    : mb_substr('Some sources failed: '.implode('; ', $failures), 0, 500),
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

    private function sourceFor(JobSourceConnector $connector): JobSource
    {
        return JobSource::query()->firstOrCreate(
            [
                'name' => $connector->sourceName(),
                'type' => $connector->sourceType(),
            ],
            [
                'is_enabled' => true,
                'configuration' => ['base_url' => $connector->sourceUrl()],
            ],
        );
    }
}
