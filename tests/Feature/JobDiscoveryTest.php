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
use App\Services\JobDiscovery\JobListingImportService;
use App\Services\JobDiscovery\RemotiveConnector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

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
    $job->handle(new RemotiveConnector, app(JobListingImportService::class));

    $listing = JobListing::query()->where('title', 'Laravel Developer')->firstOrFail();
    expect($listing->company)->toBe('Example Ltd')
        ->and($listing->description)->toBe('Build Laravel applications in PHP.')
        ->and($listing->work_type)->toBe('Remote');

    $run = SearchRun::query()->whereBelongsTo($user)->firstOrFail();
    expect($run->status)->toBe('completed')
        ->and($run->result_count)->toBe(1);

    $sourceListing = JobSourceListing::query()
        ->where('job_listing_id', $listing->id)
        ->firstOrFail();
    expect($sourceListing->source_url)->toBe('https://remotive.com/remote-jobs/example-123')
        ->and($sourceListing->external_id)->toBe('123')
        ->and($sourceListing->retrieved_at)->not->toBeNull();

    Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://remotive.com/api/remote-jobs'));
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
