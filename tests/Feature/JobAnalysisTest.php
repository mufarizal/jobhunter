<?php

use App\Models\CvProfile;
use App\Models\CvVersion;
use App\Models\JobListing;
use App\Models\JobMatch;
use App\Models\User;
use App\Services\JobMatching\JobMatchSchemaValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

pest()->use(RefreshDatabase::class);

beforeEach(function () {
    config()->set('ai.ollama', [
        'base_url' => 'http://ollama.test:11434',
        'chat_path' => '/api/chat',
        'default_model' => 'gemma4-hermes:latest',
        'connect_timeout' => 5,
        'timeout' => 60,
    ]);
});

test('the match schema validates structured evidence and score', function () {
    $validated = (new JobMatchSchemaValidator)->validate([
        'summary' => 'Remote PHP role.',
        'classification' => 'Backend role',
        'score' => 72,
        'evidence' => ['CV states PHP', 'Job requires PHP'],
        'skill_gaps' => ['Laravel information is not evidenced'],
        'recommendation' => 'Use the CV that has stronger PHP evidence.',
    ]);

    expect($validated['score'])->toBe(72)
        ->and($validated['evidence'])->toBe(['CV states PHP', 'Job requires PHP'])
        ->and($validated['skill_gaps'])->toBe(['Laravel information is not evidenced']);
});

test('the match schema rejects invalid scores', function () {
    expect(fn () => (new JobMatchSchemaValidator)->validate([
        'summary' => 'Summary',
        'classification' => 'Backend',
        'score' => 101,
        'evidence' => [],
        'skill_gaps' => [],
        'recommendation' => 'Unknown',
    ]))->toThrow(InvalidArgumentException::class, 'AI score must be between 0 and 100.');
});

test('it stores a grounded analysis against the exact cv version', function () {
    Http::preventStrayRequests();
    Http::fake([
        'http://ollama.test:11434/api/tags' => Http::response([
            'models' => [['name' => 'gemma4-hermes:latest']],
        ]),
        'http://ollama.test:11434/api/chat' => Http::response([
            'message' => [
                'role' => 'assistant',
                'content' => json_encode([
                    'summary' => 'PHP backend role.',
                    'classification' => 'Backend',
                    'score' => 80,
                    'evidence' => ['CV mentions PHP', 'Job description requires PHP'],
                    'skill_gaps' => ['Laravel not evidenced'],
                    'recommendation' => 'Not evidenced where Laravel experience is unknown.',
                ]),
            ],
        ]),
    ]);

    $user = User::factory()->create();
    $profile = CvProfile::create([
        'user_id' => $user->id,
        'name' => 'Primary CV',
        'is_active' => true,
    ]);
    $cv = CvVersion::create([
        'cv_profile_id' => $profile->id,
        'original_filename' => 'cv.pdf',
        'disk' => 'cvs',
        'file_path' => 'profiles/cv.pdf',
        'mime_type' => 'application/pdf',
        'file_size' => 100,
        'extracted_text' => 'PHP developer with experience using PHP.',
        'version' => 1,
    ]);
    $job = JobListing::create([
        'title' => 'PHP Developer',
        'company' => 'Example Ltd',
        'location' => 'Remote',
        'description' => 'PHP and backend development are required.',
        'fingerprint' => 'php-analysis-job',
    ]);

    $this->actingAs($user)
        ->post(route('jobs.analyze', [$job, $cv]))
        ->assertOk()
        ->assertJsonPath('score', 80)
        ->assertJsonPath('cv_version_id', $cv->id);

    $match = JobMatch::query()->whereBelongsTo($job, 'jobListing')->firstOrFail();
    expect($match->cv_version_id)->toBe($cv->id)
        ->and($match->model)->toBe('gemma4-hermes:latest')
        ->and($match->score)->toBe(80);
});

test('a user cannot analyze a job with another users cv', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $profile = CvProfile::create([
        'user_id' => $owner->id,
        'name' => 'Private CV',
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
    $job = JobListing::create([
        'title' => 'PHP Developer',
        'company' => 'Example Ltd',
        'description' => 'PHP role.',
        'fingerprint' => 'private-cv-job',
    ]);

    $this->actingAs($otherUser)
        ->post(route('jobs.analyze', [$job, $cv]))
        ->assertNotFound();
});

test('missing ai evidence is stored as unknown rather than invented facts', function () {
    Http::preventStrayRequests();
    Http::fake([
        'http://ollama.test:11434/api/tags' => Http::response([
            'models' => [['name' => 'gemma4-hermes:latest']],
        ]),
        'http://ollama.test:11434/api/chat' => Http::response([
            'message' => [
                'role' => 'assistant',
                'content' => json_encode([
                    'summary' => 'Insufficient evidence.',
                    'classification' => 'Unknown',
                    'score' => 0,
                    'evidence' => ['No matching candidate fact was provided'],
                    'skill_gaps' => ['Unknown: evidence for required skills'],
                    'recommendation' => 'Treat every missing fact as unknown.',
                ]),
            ],
        ]),
    ]);

    $user = User::factory()->create();
    $profile = CvProfile::create([
        'user_id' => $user->id,
        'name' => 'Empty CV',
        'is_active' => true,
    ]);
    $cv = CvVersion::create([
        'cv_profile_id' => $profile->id,
        'original_filename' => 'cv.pdf',
        'disk' => 'cvs',
        'file_path' => 'profiles/cv-empty.pdf',
        'mime_type' => 'application/pdf',
        'file_size' => 100,
        'extracted_text' => null,
        'version' => 1,
    ]);
    $job = JobListing::create([
        'title' => 'Unknown Role',
        'company' => 'Unknown Company',
        'description' => 'Requirements unknown.',
        'fingerprint' => 'missing-evidence-job',
    ]);

    $this->actingAs($user)
        ->post(route('jobs.analyze', [$job, $cv]))
        ->assertOk()
        ->assertJsonPath('classification', 'Unknown')
        ->assertJsonPath('score', 0);
});

test('it recommends the highest scoring cv version for the current user', function () {
    $user = User::factory()->create();
    $profile = CvProfile::create([
        'user_id' => $user->id,
        'name' => 'CV Profiles',
        'is_active' => true,
    ]);
    $lowerCv = CvVersion::create([
        'cv_profile_id' => $profile->id,
        'original_filename' => 'low.pdf',
        'disk' => 'cvs',
        'file_path' => 'profiles/low.pdf',
        'mime_type' => 'application/pdf',
        'file_size' => 100,
        'extracted_text' => 'PHP',
        'version' => 1,
    ]);
    $higherCv = CvVersion::create([
        'cv_profile_id' => $profile->id,
        'original_filename' => 'high.pdf',
        'disk' => 'cvs',
        'file_path' => 'profiles/high.pdf',
        'mime_type' => 'application/pdf',
        'file_size' => 100,
        'extracted_text' => 'PHP and Laravel',
        'version' => 2,
    ]);
    $job = JobListing::create([
        'title' => 'Laravel Developer',
        'company' => 'Example Ltd',
        'description' => 'PHP and Laravel role.',
        'fingerprint' => 'recommended-cv-job',
    ]);
    JobMatch::create([
        'job_listing_id' => $job->id,
        'cv_version_id' => $lowerCv->id,
        'score' => 55,
        'explanation' => '{}',
        'model' => 'gemma4-hermes:latest',
        'analyzed_at' => now(),
    ]);
    JobMatch::create([
        'job_listing_id' => $job->id,
        'cv_version_id' => $higherCv->id,
        'score' => 88,
        'explanation' => '{}',
        'model' => 'gemma4-hermes:latest',
        'analyzed_at' => now(),
    ]);

    $this->actingAs($user)
        ->get(route('jobs.recommended-cv', $job))
        ->assertOk()
        ->assertJsonPath('recommended_cv_version_id', $higherCv->id)
        ->assertJsonPath('score', 88);
});
