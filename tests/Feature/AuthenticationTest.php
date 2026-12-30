<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(function () {
    config()->set('auth.jobhunter', [
        'name' => 'JobHunter',
        'email' => 'admin@jobhunter.local',
        'password' => 'test-login-password',
    ]);
});

test('guests are redirected from the dashboard to login', function () {
    $this->get(route('dashboard'))
        ->assertRedirect(route('login'));
});

test('a user can log in and access the dashboard', function () {
    $this->post(route('login.store'), [
        'password' => 'test-login-password',
    ])
        ->assertRedirect(route('dashboard'));

    $user = User::where('email', 'admin@jobhunter.local')->first();
    $this->assertAuthenticatedAs($user);
    $this->assertDatabaseHas('users', [
        'email' => 'admin@jobhunter.local',
    ]);
    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Dashboard');
});

test('invalid login credentials are rejected', function () {
    $this->from(route('login'))
        ->post(route('login.store'), [
            'password' => 'incorrect-password',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('password');

    $this->assertGuest();
});

test('an authenticated user can log out', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('home'));

    $this->assertGuest();
});

test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});
