<?php

use App\Models\CvProfile;
use App\Models\CvVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

pest()->use(RefreshDatabase::class);

test('guests cannot manage cvs', function () {
    $this->get(route('cvs.index'))->assertRedirect(route('login'));
});

test('an authenticated user can upload a private cv', function () {
    Storage::fake('cvs');
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('cvs.store'), [
            'name' => 'CV Operator',
            'category' => 'Produksi',
            'file' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $profile = CvProfile::whereBelongsTo($user)->firstOrFail();
    $version = $profile->versions()->firstOrFail();

    expect($profile->name)->toBe('CV Operator')
        ->and($profile->category)->toBe('Produksi')
        ->and($version->version)->toBe(1)
        ->and($version->disk)->toBe('cvs');
    Storage::disk('cvs')->assertExists($version->file_path);
});

test('cv upload rejects unsupported file types', function () {
    Storage::fake('cvs');
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('cvs.store'), [
            'name' => 'CV Invalid',
            'file' => UploadedFile::fake()->create('notes.txt', 20, 'text/plain'),
        ])
        ->assertSessionHasErrors('file');

    $this->assertDatabaseCount('cv_profiles', 0);
});

test('a user can update and delete a cv', function () {
    Storage::fake('cvs');
    $user = User::factory()->create();
    $profile = CvProfile::create([
        'user_id' => $user->id,
        'name' => 'Old Name',
        'category' => 'Old',
        'is_active' => true,
    ]);
    $version = CvVersion::create([
        'cv_profile_id' => $profile->id,
        'original_filename' => 'cv.pdf',
        'disk' => 'cvs',
        'file_path' => 'profiles/cv.pdf',
        'mime_type' => 'application/pdf',
        'file_size' => 100,
        'version' => 1,
    ]);
    $absolutePath = Storage::disk('cvs')->path($version->file_path);
    if (! is_dir(dirname($absolutePath))) {
        mkdir(dirname($absolutePath), 0755, true);
    }
    file_put_contents($absolutePath, 'private cv content');
    Storage::disk('cvs')->assertExists($version->file_path);

    $this->actingAs($user)
        ->put(route('cvs.update', $profile), [
            'name' => 'New Name',
            'category' => 'IT',
            'is_active' => '0',
        ])
        ->assertRedirect(route('cvs.show', $profile));

    $profile->refresh();
    expect($profile->name)->toBe('New Name')
        ->and($profile->category)->toBe('IT')
        ->and($profile->is_active)->toBeFalse();

    $this->delete(route('cvs.destroy', $profile))
        ->assertRedirect(route('cvs.index'))
        ->assertSessionHas('status');

    $this->assertDatabaseMissing('cv_profiles', ['id' => $profile->id]);
    Storage::disk('cvs')->assertMissing($version->file_path);
});

test('a user can add a second cv version', function () {
    Storage::fake('cvs');
    $user = User::factory()->create();
    $profile = CvProfile::create([
        'user_id' => $user->id,
        'name' => 'CV',
        'is_active' => true,
    ]);
    CvVersion::create([
        'cv_profile_id' => $profile->id,
        'original_filename' => 'cv-v1.pdf',
        'disk' => 'cvs',
        'file_path' => 'profiles/cv-v1.pdf',
        'mime_type' => 'application/pdf',
        'file_size' => 100,
        'version' => 1,
    ]);

    $this->actingAs($user)
        ->post(route('cvs.versions.store', $profile), [
            'file' => UploadedFile::fake()->create('cv-v2.pdf', 120, 'application/pdf'),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('cvs.show', $profile));

    expect($profile->versions()->count())->toBe(2)
        ->and($profile->versions()->orderByDesc('version')->first()->version)->toBe(2);
});

test('a user cannot view another users cv', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $profile = CvProfile::create([
        'user_id' => $owner->id,
        'name' => 'Private CV',
        'is_active' => true,
    ]);

    $this->actingAs($otherUser)
        ->get(route('cvs.show', $profile))
        ->assertNotFound();
});

test('an owner can download their cv version', function () {
    Storage::fake('cvs');
    $user = User::factory()->create();
    $profile = CvProfile::create([
        'user_id' => $user->id,
        'name' => 'Private CV',
        'is_active' => true,
    ]);
    $version = CvVersion::create([
        'cv_profile_id' => $profile->id,
        'original_filename' => 'cv.pdf',
        'disk' => 'cvs',
        'file_path' => 'profiles/cv.pdf',
        'mime_type' => 'application/pdf',
        'file_size' => 100,
        'version' => 1,
    ]);
    Storage::disk('cvs')->put($version->file_path, 'private cv content');

    $this->actingAs($user)
        ->get(route('cvs.versions.download', [$profile, $version]))
        ->assertOk()
        ->assertDownload('cv.pdf');
});
