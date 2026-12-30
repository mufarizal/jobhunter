<?php

use App\Models\Application;
use App\Models\ApplicationStatusHistory;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

test('guests cannot view application tracker', function () {
    $this->get(route('applications.index'))->assertRedirect(route('login'));
});

test('a user can mark a job as interested', function () {
    $user = User::factory()->create();
    $job = JobListing::create([
        'title' => 'PHP Developer',
        'company' => 'Example Ltd',
        'description' => 'PHP role.',
        'fingerprint' => 'interested-job',
    ]);

    $this->actingAs($user)
        ->post(route('applications.interested', $job))
        ->assertRedirect();

    $application = Application::query()->whereBelongsTo($user)->firstOrFail();
    expect($application->status)->toBe('interested');

    $history = ApplicationStatusHistory::query()
        ->where('application_id', $application->id)
        ->firstOrFail();
    expect($history->old_status)->toBeNull()
        ->and($history->new_status)->toBe('interested');
});

test('a user can mark a job as applied with a manual date', function () {
    $user = User::factory()->create();
    $job = JobListing::create([
        'title' => 'Laravel Developer',
        'company' => 'Example Ltd',
        'description' => 'Laravel role.',
        'fingerprint' => 'applied-job',
    ]);

    $this->actingAs($user)
        ->post(route('applications.applied', $job), [
            'applied_at' => '2026-12-30',
        ])
        ->assertRedirect();

    $application = Application::query()->whereBelongsTo($user)->firstOrFail();
    expect($application->status)->toBe('applied')
        ->and($application->applied_at->format('Y-m-d'))->toBe('2026-12-30');

    expect(ApplicationStatusHistory::query()
        ->where('application_id', $application->id)
        ->where('new_status', 'applied')
        ->exists())->toBeTrue();
});

test('status updates save notes and append status history', function () {
    $user = User::factory()->create();
    $job = JobListing::create([
        'title' => 'IT Support',
        'company' => 'Example Ltd',
        'description' => 'IT role.',
        'fingerprint' => 'status-history-job',
    ]);
    $application = Application::create([
        'user_id' => $user->id,
        'job_listing_id' => $job->id,
        'status' => 'interested',
        'notes' => 'Initial note',
    ]);

    $this->actingAs($user)
        ->put(route('applications.update', $application), [
            'status' => 'interview',
            'applied_at' => '2026-12-29',
            'notes' => 'Interview scheduled manually.',
        ])
        ->assertRedirect();

    $application->refresh();
    expect($application->status)->toBe('interview')
        ->and($application->notes)->toBe('Interview scheduled manually.');

    $history = ApplicationStatusHistory::query()
        ->where('application_id', $application->id)
        ->firstOrFail();
    expect($history->old_status)->toBe('interested')
        ->and($history->new_status)->toBe('interview');
});

test('application tracker filters by status and search', function () {
    $user = User::factory()->create();
    $matchingJob = JobListing::create([
        'title' => 'PHP Developer',
        'company' => 'Alpha',
        'description' => 'PHP role.',
        'fingerprint' => 'matching-tracker-job',
    ]);
    $otherJob = JobListing::create([
        'title' => 'Java Developer',
        'company' => 'Beta',
        'description' => 'Java role.',
        'fingerprint' => 'other-tracker-job',
    ]);
    Application::create([
        'user_id' => $user->id,
        'job_listing_id' => $matchingJob->id,
        'status' => 'applied',
    ]);
    Application::create([
        'user_id' => $user->id,
        'job_listing_id' => $otherJob->id,
        'status' => 'interested',
    ]);

    $this->actingAs($user)
        ->get(route('applications.index', ['status' => 'applied', 'search' => 'PHP']))
        ->assertOk()
        ->assertSee('PHP Developer')
        ->assertDontSee('Java Developer');
});

test('another user cannot update an application', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $job = JobListing::create([
        'title' => 'Private Application',
        'company' => 'Example Ltd',
        'description' => 'Private role.',
        'fingerprint' => 'private-application-job',
    ]);
    $application = Application::create([
        'user_id' => $owner->id,
        'job_listing_id' => $job->id,
        'status' => 'interested',
    ]);

    $this->actingAs($otherUser)
        ->put(route('applications.update', $application), [
            'status' => 'rejected',
        ])
        ->assertNotFound();
});
