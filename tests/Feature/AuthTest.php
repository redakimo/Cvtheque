<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('registration page is accessible', function () {
    $response = $this->get(route('register'));
    $response->assertStatus(200);
    $response->assertViewIs('auth.register');
});

test('login page is accessible', function () {
    $response = $this->get(route('login'));
    $response->assertStatus(200);
    $response->assertViewIs('auth.login');
});

test('user can register as candidate', function () {
    $response = $this->post(route('register'), [
        'name' => 'Test Candidat',
        'email' => 'test@example.com',
        'password' => 'Test@12345',
        'password_confirmation' => 'Test@12345',
        'role' => 'candidate',
        'gdpr_consent' => '1',
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('users', ['email' => 'test@example.com', 'role' => 'candidate']);
});

test('user cannot register without gdpr consent', function () {
    $response = $this->post(route('register'), [
        'name' => 'Test',
        'email' => 'nogdpr@example.com',
        'password' => 'Test@12345',
        'password_confirmation' => 'Test@12345',
        'role' => 'candidate',
    ]);

    $response->assertSessionHasErrors('gdpr_consent');
});

test('user can login with valid credentials', function () {
    $user = User::factory()->create([
        'email' => 'login@example.com',
        'password' => bcrypt('Test@12345'),
        'status' => 'active',
        'email_verified_at' => now(),
    ]);

    $response = $this->post(route('login'), [
        'email' => 'login@example.com',
        'password' => 'Test@12345',
    ]);

    $this->assertAuthenticated();
});

test('user cannot login with invalid password', function () {
    $user = User::factory()->create([
        'email' => 'wrong@example.com',
        'password' => bcrypt('correctpassword'),
        'status' => 'active',
    ]);

    $this->post(route('login'), [
        'email' => 'wrong@example.com',
        'password' => 'wrongpassword',
    ]);

    $this->assertGuest();
});

test('authenticated user can logout', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->post(route('logout'));
    $this->assertGuest();
});

test('candidate dashboard requires authentication', function () {
    $response = $this->get(route('candidate.dashboard'));
    $response->assertRedirect(route('login'));
});

test('candidate can access dashboard after login', function () {
    $user = User::factory()->create([
        'role' => 'candidate',
        'status' => 'active',
        'email_verified_at' => now(),
    ]);
    $user->candidate()->create(['privacy_level' => 'public']);

    $response = $this->actingAs($user)->get(route('candidate.dashboard'));
    $response->assertStatus(200);
});
