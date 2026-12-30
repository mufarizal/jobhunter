<?php

use App\Models\AiDocument;
use App\Models\Application;
use App\Models\CvProfile;
use App\Models\CvVersion;
use App\Models\JobListing;
use App\Models\SavedJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;

pest()->use(RefreshDatabase::class);

test('an owner can view their cv profile', function () {
    $owner = User::factory()->create();
    $profile = CvProfile::create([
        'user_id' => $owner->id,
        'name' => 'Primary CV',
        'category' => 'Technology',
        'is_active' => true,
    ]);

    expect(Gate::forUser($owner)->allows('view', $profile))->toBeTrue();
});

test('another user cannot view a cv profile', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $profile = CvProfile::create([
        'user_id' => $owner->id,
        'name' => 'Private CV',
        'is_active' => true,
    ]);

    expect(Gate::forUser($otherUser)->allows('view', $profile))->toBeFalse();
});

test('cv versions remain isolated through their profile', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $profile = CvProfile::create([
        'user_id' => $owner->id,
        'name' => 'Private CV',
        'is_active' => true,
    ]);
    $version = CvVersion::create([
        'cv_profile_id' => $profile->id,
        'original_filename' => 'cv.pdf',
        'disk' => 'private',
        'file_path' => 'cvs/cv.pdf',
        'mime_type' => 'application/pdf',
        'file_size' => 1024,
        'version' => 1,
    ]);

    expect(Gate::forUser($owner)->allows('view', $version))->toBeTrue()
        ->and(Gate::forUser($otherUser)->allows('view', $version))->toBeFalse();
});

test('saved jobs and applications are visible only to their owner', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $job = JobListing::create([
        'title' => 'PHP Developer',
        'company' => 'Example',
        'location' => 'Jakarta',
        'description' => 'Build web applications.',
        'fingerprint' => 'example-job',
    ]);
    $savedJob = SavedJob::create([
        'user_id' => $owner->id,
        'job_listing_id' => $job->id,
        'saved_at' => now(),
    ]);
    $application = Application::create([
        'user_id' => $owner->id,
        'job_listing_id' => $job->id,
        'status' => 'interested',
    ]);

    expect(Gate::forUser($owner)->allows('view', $savedJob))->toBeTrue()
        ->and(Gate::forUser($otherUser)->allows('view', $savedJob))->toBeFalse()
        ->and(Gate::forUser($owner)->allows('view', $application))->toBeTrue()
        ->and(Gate::forUser($otherUser)->allows('view', $application))->toBeFalse();
});

test('ai documents are visible only to their owner', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $job = JobListing::create([
        'title' => 'Laravel Developer',
        'company' => 'Example',
        'location' => 'Remote',
        'description' => 'Build Laravel applications.',
        'fingerprint' => 'laravel-job',
    ]);
    $document = AiDocument::create([
        'user_id' => $owner->id,
        'job_listing_id' => $job->id,
        'type' => 'cover_letter',
        'language' => 'id',
        'content' => 'Surat lamaran.',
    ]);

    expect(Gate::forUser($owner)->allows('view', $document))->toBeTrue()
        ->and(Gate::forUser($otherUser)->allows('view', $document))->toBeFalse();
});
