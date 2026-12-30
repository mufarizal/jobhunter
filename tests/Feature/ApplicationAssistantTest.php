<?php

use App\Models\AiDocument;
use App\Models\CvProfile;
use App\Models\CvVersion;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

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

test('guests cannot access application drafts', function () {
    $this->get(route('ai.documents.index'))->assertRedirect(route('login'));
});

test('the owner can generate and edit an evidence grounded cover letter', function () {
    Http::preventStrayRequests();
    Http::fake([
        'http://ollama.test:11434/api/tags' => Http::response([
            'models' => [['name' => 'gemma4-hermes:latest']],
        ]),
        'http://ollama.test:11434/api/chat' => Http::response([
            'message' => [
                'role' => 'assistant',
                'content' => 'Saya mencantumkan pengalaman PHP berdasarkan CV. Informasi lain not evidenced.',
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
        'extracted_text' => 'Experience: PHP application development.',
        'version' => 1,
    ]);
    $job = JobListing::create([
        'title' => 'PHP Developer',
        'company' => 'Example Ltd',
        'description' => 'PHP application development role.',
        'fingerprint' => 'cover-letter-job',
    ]);

    $this->actingAs($user)
        ->post(route('ai.documents.store', $job), [
            'cv_version_id' => $cv->id,
            'type' => 'cover_letter',
            'language' => 'id',
        ])
        ->assertRedirect();

    $document = AiDocument::query()->whereBelongsTo($user)->firstOrFail();
    expect($document->type)->toBe('cover_letter')
        ->and($document->language)->toBe('id')
        ->and($document->cv_version_id)->toBe($cv->id);

    $this->put(route('ai.documents.update', $document), [
        'content' => 'Draf yang telah ditinjau oleh pengguna dan diedit secara manual.',
    ])
        ->assertRedirect(route('ai.documents.edit', $document));

    $document->refresh();
    expect($document->content)->toBe('Draf yang telah ditinjau oleh pengguna dan diedit secara manual.');
});

test('unsupported draft types are rejected', function () {
    $user = User::factory()->create();
    $profile = CvProfile::create([
        'user_id' => $user->id,
        'name' => 'CV',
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
        'fingerprint' => 'unsupported-draft-job',
    ]);

    $this->actingAs($user)
        ->post(route('ai.documents.store', $job), [
            'cv_version_id' => $cv->id,
            'type' => 'email_send',
            'language' => 'id',
        ])
        ->assertSessionHasErrors('type');

    $this->assertDatabaseCount('ai_documents', 0);
});

test('unsupported application claims are rejected before draft storage', function () {
    Http::preventStrayRequests();
    Http::fake([
        'http://ollama.test:11434/api/tags' => Http::response([
            'models' => [['name' => 'gemma4-hermes:latest']],
        ]),
        'http://ollama.test:11434/api/chat' => Http::response([
            'message' => [
                'role' => 'assistant',
                'content' => 'Application submitted successfully. I hold a degree and graduated.',
            ],
        ]),
    ]);

    $user = User::factory()->create();
    $profile = CvProfile::create([
        'user_id' => $user->id,
        'name' => 'CV',
        'is_active' => true,
    ]);
    $cv = CvVersion::create([
        'cv_profile_id' => $profile->id,
        'original_filename' => 'cv.pdf',
        'disk' => 'cvs',
        'file_path' => 'profiles/cv-safe.pdf',
        'mime_type' => 'application/pdf',
        'file_size' => 100,
        'extracted_text' => 'Experience: PHP only.',
        'version' => 1,
    ]);
    $job = JobListing::create([
        'title' => 'PHP Developer',
        'company' => 'Example Ltd',
        'description' => 'PHP role.',
        'fingerprint' => 'unsafe-draft-job',
    ]);

    $this->actingAs($user)
        ->post(route('ai.documents.store', $job), [
            'cv_version_id' => $cv->id,
            'type' => 'cover_letter',
            'language' => 'en',
        ])
        ->assertSessionHasErrors('draft');

    $this->assertDatabaseCount('ai_documents', 0);
});

test('a user cannot edit another users application draft', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $job = JobListing::create([
        'title' => 'PHP Developer',
        'company' => 'Example Ltd',
        'description' => 'PHP role.',
        'fingerprint' => 'private-draft-job',
    ]);
    $document = AiDocument::create([
        'user_id' => $owner->id,
        'job_listing_id' => $job->id,
        'type' => 'cover_letter',
        'language' => 'id',
        'content' => 'Private draft.',
    ]);

    $this->actingAs($otherUser)
        ->get(route('ai.documents.edit', $document))
        ->assertNotFound();
});

test('an owner can download a draft as plain text', function () {
    $user = User::factory()->create();
    $job = JobListing::create([
        'title' => 'PHP Developer',
        'company' => 'Example Ltd',
        'description' => 'PHP role.',
        'fingerprint' => 'download-draft-job',
    ]);
    $document = AiDocument::create([
        'user_id' => $user->id,
        'job_listing_id' => $job->id,
        'type' => 'application_email',
        'language' => 'id',
        'content' => 'Draft email lamaran.',
    ]);

    $this->actingAs($user)
        ->get(route('ai.documents.download', $document))
        ->assertOk()
        ->assertDownload('application-email-'.$document->id.'.txt')
        ->assertHeader('content-type', 'text/plain; charset=UTF-8');
});
