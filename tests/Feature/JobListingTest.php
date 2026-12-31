<?php

use App\Models\Application;
use App\Models\CvProfile;
use App\Models\CvVersion;
use App\Models\JobListing;
use App\Models\JobMatch;
use App\Models\JobSource;
use App\Models\JobSourceListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

test('guests cannot view job listings', function () {
    $this->get(route('jobs.index'))->assertRedirect(route('login'));
});

test('authenticated users see all discovered jobs including unscored jobs', function () {
    $user = User::factory()->create();
    JobListing::create([
        'title' => 'PHP Developer',
        'company' => 'Example Ltd',
        'location' => 'Jakarta',
        'description' => 'PHP role.',
        'work_type' => 'Onsite',
        'fingerprint' => 'php-listing',
    ]);
    JobListing::create([
        'title' => 'Laravel Developer',
        'company' => 'Example Ltd',
        'location' => 'Remote',
        'description' => 'Laravel role.',
        'work_type' => 'Remote',
        'fingerprint' => 'laravel-listing',
    ]);

    $this->actingAs($user)
        ->get(route('jobs.index'))
        ->assertOk()
        ->assertSee('PHP Developer')
        ->assertSee('Laravel Developer')
        ->assertSee('Belum dinilai');
});

test('job list filters search location and work type', function () {
    $user = User::factory()->create();
    JobListing::create([
        'title' => 'PHP Developer',
        'company' => 'Alpha',
        'location' => 'Jakarta',
        'description' => 'PHP role.',
        'work_type' => 'Onsite',
        'fingerprint' => 'php-filter',
    ]);
    JobListing::create([
        'title' => 'Laravel Developer',
        'company' => 'Beta',
        'location' => 'Remote',
        'description' => 'Laravel role.',
        'work_type' => 'Remote',
        'fingerprint' => 'laravel-filter',
    ]);

    $this->actingAs($user)
        ->get(route('jobs.index', ['search' => 'Laravel', 'location' => 'Remote', 'work_type' => 'Remote']))
        ->assertOk()
        ->assertSee('Laravel Developer')
        ->assertDontSee('PHP Developer');
});

test('job listing sorts keep missing publication dates after dated jobs', function () {
    $user = User::factory()->create();
    JobListing::create([
        'title' => 'Newest Job',
        'company' => 'Example Ltd',
        'description' => 'Recent role.',
        'fingerprint' => 'newest-job',
        'published_at' => '2026-12-30 10:00:00',
    ]);
    JobListing::create([
        'title' => 'Oldest Job',
        'company' => 'Example Ltd',
        'description' => 'Older role.',
        'fingerprint' => 'oldest-job',
        'published_at' => '2026-12-20 10:00:00',
    ]);
    JobListing::create([
        'title' => 'Undated Job',
        'company' => 'Example Ltd',
        'description' => 'Unpublished date role.',
        'fingerprint' => 'undated-job',
    ]);

    foreach ([
        '' => ['Newest Job', 'Oldest Job', 'Undated Job'],
        'oldest' => ['Oldest Job', 'Newest Job', 'Undated Job'],
        'company' => ['Newest Job', 'Oldest Job', 'Undated Job'],
        'score' => ['Newest Job', 'Oldest Job', 'Undated Job'],
    ] as $sort => $expectedOrder) {
        $this->actingAs($user)
            ->get(route('jobs.index', $sort === '' ? [] : ['sort' => $sort]))
            ->assertOk()
            ->assertSeeInOrder($expectedOrder);
    }
});

test('job detail displays source application link and owner match only', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $profile = CvProfile::create([
        'user_id' => $owner->id,
        'name' => 'Owner CV',
        'is_active' => true,
    ]);
    $cv = CvVersion::create([
        'cv_profile_id' => $profile->id,
        'original_filename' => 'cv.pdf',
        'disk' => 'cvs',
        'file_path' => 'profiles/cv.pdf',
        'mime_type' => 'application/pdf',
        'file_size' => 100,
        'extracted_text' => 'PHP',
        'version' => 1,
    ]);
    $otherProfile = CvProfile::create([
        'user_id' => $otherUser->id,
        'name' => 'Other CV',
        'is_active' => true,
    ]);
    $otherCv = CvVersion::create([
        'cv_profile_id' => $otherProfile->id,
        'original_filename' => 'other.pdf',
        'disk' => 'cvs',
        'file_path' => 'profiles/other.pdf',
        'mime_type' => 'application/pdf',
        'file_size' => 100,
        'extracted_text' => 'Java',
        'version' => 1,
    ]);
    $job = JobListing::create([
        'title' => 'PHP Developer',
        'company' => 'Example Ltd',
        'location' => 'Remote',
        'description' => 'PHP role.',
        'fingerprint' => 'detail-job',
    ]);
    $source = JobSource::create([
        'name' => 'Remotive',
        'type' => 'remotive_public_api',
        'is_enabled' => true,
    ]);
    JobSourceListing::create([
        'job_listing_id' => $job->id,
        'job_source_id' => $source->id,
        'external_id' => '100',
        'source_url' => 'https://remotive.com/remote-jobs/php-developer-100',
        'application_method' => 'third_party_link',
        'retrieved_at' => now(),
    ]);
    JobMatch::create([
        'job_listing_id' => $job->id,
        'cv_version_id' => $cv->id,
        'score' => 82,
        'explanation' => json_encode(['summary' => 'Owner match evidence']),
        'skill_gaps' => [],
        'model' => 'gemma4-hermes:latest',
        'analyzed_at' => now(),
    ]);
    JobMatch::create([
        'job_listing_id' => $job->id,
        'cv_version_id' => $otherCv->id,
        'score' => 99,
        'explanation' => json_encode(['summary' => 'Other private match evidence']),
        'skill_gaps' => [],
        'model' => 'gemma4-hermes:latest',
        'analyzed_at' => now(),
    ]);

    $this->actingAs($owner)
        ->get(route('jobs.show', $job))
        ->assertOk()
        ->assertSee('Owner match evidence')
        ->assertDontSee('Other private match evidence')
        ->assertSee('https://remotive.com/remote-jobs/php-developer-100')
        ->assertSee('tidak mengirim lamaran');
});

test('dashboard displays database counts and new job indicators', function () {
    $user = User::factory()->create();
    CvProfile::create([
        'user_id' => $user->id,
        'name' => 'CV',
        'is_active' => true,
    ]);
    JobListing::create([
        'title' => 'Recent Job',
        'company' => 'Example Ltd',
        'description' => 'Recent role.',
        'fingerprint' => 'recent-dashboard-job',
        'created_at' => now(),
    ]);
    Application::create([
        'user_id' => $user->id,
        'job_listing_id' => JobListing::first()->id,
        'status' => 'applied',
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('1')
        ->assertSee('Recent Job');
});
