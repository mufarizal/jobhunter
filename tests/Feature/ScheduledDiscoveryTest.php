<?php

use App\Jobs\RunScheduledJobDiscovery;
use App\Models\SearchRun;
use App\Models\User;
use App\Models\UserPreference;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;

pest()->use(RefreshDatabase::class);

test('due discovery command dispatches a background job', function () {
    Queue::fake();

    $user = User::factory()->create();
    UserPreference::create([
        'user_id' => $user->id,
        'work_preferences' => ['Remote'],
        'default_interval_hours' => 6,
        'locale' => 'id',
    ]);

    expect(Artisan::call('discovery:run-due'))->toBe(0);

    Queue::assertPushed(RunScheduledJobDiscovery::class);
    expect(SearchRun::query()->whereBelongsTo($user)->firstOrFail()->status)->toBe('queued');
});

test('due discovery command skips a user before the interval elapses', function () {
    Queue::fake();

    $user = User::factory()->create();
    UserPreference::create([
        'user_id' => $user->id,
        'work_preferences' => ['Remote'],
        'default_interval_hours' => 6,
        'locale' => 'id',
    ]);
    SearchRun::create([
        'user_id' => $user->id,
        'started_at' => now()->subHour(),
        'status' => 'completed',
        'result_count' => 3,
    ]);

    expect(Artisan::call('discovery:run-due'))->toBe(0);

    Queue::assertNothingPushed();
});
