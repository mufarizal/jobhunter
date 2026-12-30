<?php

use App\Models\ConnectedBrowserSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

pest()->use(RefreshDatabase::class);

test('guests cannot view connected browser settings', function () {
    $this->get(route('connected-browser.index'))->assertRedirect(route('login'));
});

test('a user sees browser unavailable until a portal is approved', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('connected-browser.index'))
        ->assertOk()
        ->assertSee('Belum tersedia untuk portal mana pun')
        ->assertDontSee('Pasword')
        ->assertDontSee('Cookie');
});

test('a user can revoke and delete only their browser session', function () {
    Storage::fake('local');
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $session = ConnectedBrowserSession::create([
        'user_id' => $owner->id,
        'portal' => 'approved-portal',
        'status' => 'expired',
        'expires_at' => now()->addHour(),
        'storage_path' => 'private/browser/approved-portal',
    ]);
    Storage::disk('local')->makeDirectory($session->storage_path);
    Storage::disk('local')->put($session->storage_path.'/state.json', '{"test":true}');

    $this->actingAs($otherUser)
        ->delete(route('connected-browser.revoke', $session))
        ->assertNotFound();

    $this->actingAs($owner)
        ->delete(route('connected-browser.revoke', $session))
        ->assertRedirect(route('connected-browser.index'));

    $this->assertDatabaseMissing('connected_browser_sessions', ['id' => $session->id]);
    Storage::disk('local')->assertMissing($session->storage_path.'/state.json');
});

test('no browser session stores portal password or cookie fields', function () {
    $columns = Schema::getColumnListing('connected_browser_sessions');

    expect($columns)->not->toContain('password')
        ->and($columns)->not->toContain('cookie')
        ->and($columns)->not->toContain('cookies')
        ->and($columns)->not->toContain('storage_state');
});
