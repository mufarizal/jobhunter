<?php

namespace App\Console\Commands;

use App\Jobs\RunScheduledJobDiscovery;
use App\Models\SearchRun;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('discovery:run-due')]
#[Description('Dispatch discovery jobs that are due for each user')]
class RunDueJobDiscovery extends Command
{
    public function handle(): int
    {
        $dispatched = 0;

        User::query()->with('preferences')->eachById(function (User $user) use (&$dispatched): void {
            $interval = (int) ($user->preferences?->default_interval_hours ?: 6);
            $interval = min(max($interval, 1), 168);

            $latestRun = SearchRun::query()
                ->where('user_id', $user->id)
                ->latest('started_at')
                ->first();

            if ($latestRun !== null && $latestRun->started_at->greaterThan(now()->subHours($interval))) {
                return;
            }

            $run = SearchRun::create([
                'user_id' => $user->id,
                'started_at' => now(),
                'status' => 'queued',
                'result_count' => 0,
            ]);

            RunScheduledJobDiscovery::dispatch($user->id, $run->id);
            $dispatched++;
        });

        $this->info("Dispatched {$dispatched} discovery job(s).");

        return self::SUCCESS;
    }
}
