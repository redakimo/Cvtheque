<?php

use App\Models\Company;
use App\Models\JobOffer;
use App\Models\Recruiter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('job offers list is publicly accessible', function () {
    $response = $this->get(route('jobs.index'));
    $response->assertStatus(200);
});

test('job offer detail is accessible for published offers', function () {
    $company = Company::factory()->create();
    $recruiter = Recruiter::factory()->create(['company_id' => $company->id]);
    $job = JobOffer::factory()->create([
        'status' => 'published',
        'recruiter_id' => $recruiter->id,
        'company_id' => $company->id,
    ]);

    $response = $this->get(route('jobs.show', $job));
    $response->assertStatus(200);
});

test('recruiter can create job offer', function () {
    $company = Company::factory()->create(['status' => 'active']);
    $user = User::factory()->create(['role' => 'recruiter', 'email_verified_at' => now()]);
    $recruiter = Recruiter::factory()->create([
        'user_id' => $user->id,
        'company_id' => $company->id,
        'can_publish' => true,
    ]);

    $response = $this->actingAs($user)->post(route('recruiter.offres.store'), [
        'title' => 'Développeur Laravel',
        'description' => str_repeat('Description détaillée de l\'offre. ', 5),
        'contract_type' => 'cdi',
        'city' => 'Casablanca',
        'remote' => false,
        'experience_level' => 'mid',
        'salary_visible' => false,
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('job_offers', ['title' => 'Développeur Laravel']);
});

test('candidate cannot create job offer', function () {
    $user = User::factory()->create(['role' => 'candidate', 'email_verified_at' => now()]);

    $response = $this->actingAs($user)->post(route('recruiter.offres.store'), [
        'title' => 'Test',
        'description' => 'desc',
        'contract_type' => 'cdi',
    ]);

    $response->assertStatus(403);
});

test('recruiter can publish a job offer', function () {
    $company = Company::factory()->create();
    $user = User::factory()->create(['role' => 'recruiter', 'email_verified_at' => now()]);
    $recruiter = Recruiter::factory()->create(['user_id' => $user->id, 'company_id' => $company->id]);
    $job = JobOffer::factory()->create([
        'status' => 'draft',
        'recruiter_id' => $recruiter->id,
        'company_id' => $company->id,
    ]);

    $response = $this->actingAs($user)->post(route('recruiter.jobs.publish', $job));

    $response->assertRedirect();
    expect($job->fresh()->status)->toBe('published');
});
