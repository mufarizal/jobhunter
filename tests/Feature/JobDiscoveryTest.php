<?php

use App\Jobs\RunScheduledJobDiscovery;
use App\Models\JobListing;
use App\Models\JobSource;
use App\Models\JobSourceListing;
use App\Models\SearchKeyword;
use App\Models\SearchLocation;
use App\Models\SearchRun;
use App\Models\User;
use App\Models\UserPreference;
use App\Services\JobDiscovery\ArbeitnowConnector;
use App\Services\JobDiscovery\JobicyConnector;
use App\Services\JobDiscovery\JobListingImportService;
use App\Services\JobDiscovery\RemoteOkConnector;
use App\Services\JobDiscovery\RemotiveConnector;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use RuntimeException;

pest()->use(RefreshDatabase::class);

test('guests cannot manage discovery preferences', function () {
    $this->get(route('discovery.index'))->assertRedirect(route('login'));
});

test('the login user can save discovery preferences', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('discovery.preferences.update'), [
            'work_preferences' => ['Remote', 'Hybrid'],
            'default_interval_hours' => 12,
            'locale' => 'en',
        ])
        ->assertRedirect(route('discovery.index'))
        ->assertSessionHas('status');

    $preference = UserPreference::query()->whereBelongsTo($user)->firstOrFail();
    expect($preference->work_preferences)->toBe(['Remote', 'Hybrid'])
        ->and($preference->default_interval_hours)->toBe(12)
        ->and($preference->locale)->toBe('en');
});

test('the login user can add and delete keywords and locations', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('discovery.keywords.store'), ['keyword' => 'Laravel Developer'])
        ->assertRedirect(route('discovery.index'));
    $this->actingAs($user)
        ->post(route('discovery.locations.store'), ['location' => 'Remote'])
        ->assertRedirect(route('discovery.index'));

    $keyword = SearchKeyword::query()->whereBelongsTo($user)->firstOrFail();
    $location = SearchLocation::query()->whereBelongsTo($user)->firstOrFail();
    expect($keyword->keyword)->toBe('Laravel Developer')
        ->and($location->location)->toBe('Remote');

    $this->delete(route('discovery.keywords.destroy', $keyword))->assertRedirect(route('discovery.index'));
    $this->delete(route('discovery.locations.destroy', $location))->assertRedirect(route('discovery.index'));

    $this->assertDatabaseMissing('search_keywords', ['id' => $keyword->id]);
    $this->assertDatabaseMissing('search_locations', ['id' => $location->id]);
});

test('manual search imports normalized remote jobs and creates history', function () {
    Queue::fake();
    Http::preventStrayRequests();
    Http::fake([
        'https://remotive.com/api/remote-jobs*' => Http::response([
            'jobs' => [[
                'id' => 123,
                'url' => 'https://remotive.com/remote-jobs/example-123',
                'title' => 'Laravel Developer',
                'company_name' => 'Example Ltd',
                'category' => 'Software Development',
                'job_type' => 'full_time',
                'publication_date' => '2026-12-30T10:00:00',
                'candidate_required_location' => 'Worldwide',
                'salary' => 'Unknown',
                'description' => '<p>Build Laravel applications in PHP.</p>',
            ]],
        ]),
        'https://jobicy.com/api/v2/remote-jobs*' => Http::response([
            'jobs' => [
                [
                    'id' => 124,
                    'url' => 'https://jobicy.com/jobs/124',
                    'jobTitle' => 'Laravel Engineer',
                    'companyName' => 'Jobicy Ltd',
                    'jobGeo' => 'Worldwide',
                    'jobType' => ['full-time'],
                    'pubDate' => '2026-12-31T02:05:48+00:00',
                    'jobDescription' => '<p>Build Laravel applications.</p>',
                ],
                [
                    'id' => 125,
                    'url' => 'javascript:alert(1)',
                    'jobTitle' => 'Laravel Engineer',
                    'companyName' => 'Unsafe Ltd',
                    'jobDescription' => 'Build Laravel applications.',
                ],
            ],
        ]),
        'https://www.arbeitnow.com/api/job-board-api' => Http::response([
            'data' => [[
                'slug' => 'arbeitnow-126',
                'url' => 'https://www.arbeitnow.com/view/126',
                'title' => 'Laravel Analyst',
                'company_name' => 'Arbeitnow Ltd',
                'location' => 'Remote',
                'remote' => true,
                'created_at' => 1798689316,
                'description' => '<p>Build Laravel applications.</p>',
                'tags' => ['PHP'],
            ]],
        ]),
        'https://remoteok.com/api' => Http::response([
            ['legal' => 'Remote OK API usage terms'],
            [
                'id' => 127,
                'url' => 'https://remoteok.com/remote-jobs/127',
                'position' => 'Laravel Specialist',
                'company' => 'Remote OK Ltd',
                'location' => 'Worldwide',
                'date' => '2026-12-30T00:00:00+00:00',
                'epoch' => '1798689316',
                'description' => '<p>Build Laravel applications.</p>',
                'tags' => ['PHP'],
            ],
        ]),
    ]);

    $user = User::factory()->create();
    SearchKeyword::create([
        'user_id' => $user->id,
        'keyword' => 'Laravel',
        'is_active' => true,
    ]);
    SearchLocation::create([
        'user_id' => $user->id,
        'location' => 'Remote',
        'is_active' => true,
    ]);

    $this->actingAs($user)
        ->post(route('discovery.search'))
        ->assertRedirect(route('discovery.index'))
        ->assertSessionHas('status');

    Queue::assertPushed(RunScheduledJobDiscovery::class);
    $run = SearchRun::query()->whereBelongsTo($user)->firstOrFail();
    expect($run->status)->toBe('queued');

    $job = new RunScheduledJobDiscovery($user->id, $run->id);
    $job->handle(
        new RemotiveConnector,
        new JobicyConnector,
        new ArbeitnowConnector,
        new RemoteOkConnector,
        app(JobListingImportService::class),
    );

    $listing = JobListing::query()->where('title', 'Laravel Developer')->firstOrFail();
    expect($listing->company)->toBe('Example Ltd')
        ->and($listing->description)->toBe('Build Laravel applications in PHP.')
        ->and($listing->work_type)->toBe('Remote');

    $run = SearchRun::query()->whereBelongsTo($user)->firstOrFail();
    expect($run->status)->toBe('completed')
        ->and($run->result_count)->toBe(4);

    $sourceListing = JobSourceListing::query()
        ->where('job_listing_id', $listing->id)
        ->firstOrFail();
    expect($sourceListing->source_url)->toBe('https://remotive.com/remote-jobs/example-123')
        ->and($sourceListing->external_id)->toBe('123')
        ->and($sourceListing->retrieved_at)->not->toBeNull();

    expect(JobListing::query()->where('title', 'Laravel Engineer')->firstOrFail()->published_at->format('Y-m-d H:i:s'))
        ->toBe('2026-12-31 02:05:48')
        ->and(JobListing::query()->where('title', 'Laravel Analyst')->firstOrFail()->published_at->format('Y-m-d H:i:s'))
        ->toBe('2026-12-31 03:55:16')
        ->and(JobListing::query()->where('title', 'Laravel Specialist')->firstOrFail()->published_at->format('Y-m-d H:i:s'))
        ->toBe('2026-12-31 03:55:16')
        ->and(JobListing::query()->count())->toBe(4);

    Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://remotive.com/api/remote-jobs'));
    Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://jobicy.com/api/v2/remote-jobs'));
    Http::assertSent(fn ($request) => $request->url() === 'https://www.arbeitnow.com/api/job-board-api');
    Http::assertSent(fn ($request) => $request->url() === 'https://remoteok.com/api');
});

test('discovery completes with successful sources when another source fails', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://remotive.com/api/remote-jobs*' => Http::response([], 503),
        'https://jobicy.com/api/v2/remote-jobs*' => Http::response([
            'jobs' => [[
                'id' => 128,
                'url' => 'https://jobicy.com/jobs/128',
                'jobTitle' => 'Laravel Developer',
                'companyName' => 'Jobicy Ltd',
                'jobGeo' => 'Worldwide',
                'jobDescription' => 'Build Laravel applications.',
            ]],
        ]),
        'https://www.arbeitnow.com/api/job-board-api' => Http::response([], 503),
        'https://remoteok.com/api' => Http::response([], 503),
    ]);

    $user = User::factory()->create();
    SearchKeyword::create(['user_id' => $user->id, 'keyword' => 'Laravel', 'is_active' => true]);
    $run = SearchRun::create([
        'user_id' => $user->id,
        'started_at' => now(),
        'status' => 'queued',
        'result_count' => 0,
    ]);

    (new RunScheduledJobDiscovery($user->id, $run->id))->handle(
        new RemotiveConnector,
        new JobicyConnector,
        new ArbeitnowConnector,
        new RemoteOkConnector,
        app(JobListingImportService::class),
    );

    $run->refresh();
    expect($run->status)->toBe('completed')
        ->and($run->result_count)->toBe(1)
        ->and($run->error_summary)->toContain('Remotive returned HTTP 503')
        ->and($run->error_summary)->toContain('Arbeitnow returned HTTP 503')
        ->and($run->error_summary)->toContain('Remote OK returned HTTP 503');
});

test('discovery fails when all enabled sources fail', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://remotive.com/api/remote-jobs*' => Http::response([], 503),
        'https://jobicy.com/api/v2/remote-jobs*' => Http::response([], 503),
        'https://www.arbeitnow.com/api/job-board-api' => Http::response([], 503),
        'https://remoteok.com/api' => Http::response([], 503),
    ]);

    $user = User::factory()->create();
    $run = SearchRun::create([
        'user_id' => $user->id,
        'started_at' => now(),
        'status' => 'queued',
        'result_count' => 0,
    ]);

    expect(fn () => (new RunScheduledJobDiscovery($user->id, $run->id))->handle(
        new RemotiveConnector,
        new JobicyConnector,
        new ArbeitnowConnector,
        new RemoteOkConnector,
        app(JobListingImportService::class),
    ))->toThrow(RuntimeException::class, 'All enabled job sources failed');

    $run->refresh();
    expect($run->status)->toBe('failed')
        ->and($run->finished_at)->not->toBeNull()
        ->and($run->error_summary)->toContain('Remotive returned HTTP 503');
});

test('discovery history displays timestamps in the configured timezone', function () {
    $user = User::factory()->create();
    $this->travelTo(CarbonImmutable::parse('2026-12-31 06:00:00', 'UTC'));
    SearchRun::create([
        'user_id' => $user->id,
        'started_at' => CarbonImmutable::parse('2026-12-31 06:00:00', 'UTC'),
        'status' => 'completed',
        'result_count' => 1,
    ]);

    $this->actingAs($user)
        ->get(route('discovery.index'))
        ->assertOk()
        ->assertSee('31 Dec 2026 13:00 WIB');
});

test('deduplicates normalized jobs across repeated searches', function () {
    $source = JobSource::create([
        'name' => 'Test Source',
        'type' => 'test',
        'is_enabled' => true,
    ]);
    $job = [
        'external_id' => '456',
        'source_url' => 'https://example.com/jobs/456',
        'title' => 'PHP Developer',
        'company' => 'Example Ltd',
        'location' => 'Worldwide',
        'description' => 'Build PHP applications.',
        'work_type' => 'Remote',
        'published_at' => '2026-12-30T10:00:00',
        'application_method' => 'third_party_link',
        'retrieved_at' => now(),
        'raw_metadata' => [],
    ];
    $importer = app(JobListingImportService::class);

    $importer->import($source, [$job]);
    $importer->import($source, [$job]);

    expect(JobListing::query()->count())->toBe(1);
});
