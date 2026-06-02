<?php

use App\Models\Application;
use App\Models\Candidate;
use App\Models\Company;
use App\Models\JobOffer;
use App\Models\Recruiter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('candidate can apply to a published job', function () {
    $company = Company::factory()->create();
    $recruiterUser = User::factory()->create(['role' => 'recruiter', 'email_verified_at' => now()]);
    $recruiter = Recruiter::factory()->create(['user_id' => $recruiterUser->id, 'company_id' => $company->id]);
    $job = JobOffer::factory()->create(['status' => 'published', 'recruiter_id' => $recruiter->id, 'company_id' => $company->id]);

    $candidateUser = User::factory()->create(['role' => 'candidate', 'email_verified_at' => now()]);
    $candidate = Candidate::factory()->create(['user_id' => $candidateUser->id]);

    $response = $this->actingAs($candidateUser)->post(route('candidate.applications.apply', $job), [
        'cover_letter' => 'Je suis très motivé par cette offre.',
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('applications', [
        'candidate_id' => $candidate->id,
        'job_offer_id' => $job->id,
        'status' => 'received',
    ]);
});

test('candidate cannot apply twice to same job', function () {
    $company = Company::factory()->create();
    $recruiterUser = User::factory()->create(['role' => 'recruiter', 'email_verified_at' => now()]);
    $recruiter = Recruiter::factory()->create(['user_id' => $recruiterUser->id, 'company_id' => $company->id]);
    $job = JobOffer::factory()->create(['status' => 'published', 'recruiter_id' => $recruiter->id, 'company_id' => $company->id]);

    $candidateUser = User::factory()->create(['role' => 'candidate', 'email_verified_at' => now()]);
    $candidate = Candidate::factory()->create(['user_id' => $candidateUser->id]);
    Application::factory()->create(['candidate_id' => $candidate->id, 'job_offer_id' => $job->id]);

    $response = $this->actingAs($candidateUser)->post(route('candidate.applications.apply', $job), [
        'cover_letter' => 'Deuxième tentative.',
    ]);

    expect(Application::where(['candidate_id' => $candidate->id, 'job_offer_id' => $job->id])->count())->toBe(1);
});

test('recruiter can update application status', function () {
    $company = Company::factory()->create();
    $recruiterUser = User::factory()->create(['role' => 'recruiter', 'email_verified_at' => now()]);
    $recruiter = Recruiter::factory()->create(['user_id' => $recruiterUser->id, 'company_id' => $company->id]);
    $job = JobOffer::factory()->create(['recruiter_id' => $recruiter->id, 'company_id' => $company->id]);

    $candidateUser = User::factory()->create(['role' => 'candidate']);
    $candidate = Candidate::factory()->create(['user_id' => $candidateUser->id]);
    $application = Application::factory()->create([
        'candidate_id' => $candidate->id,
        'job_offer_id' => $job->id,
        'status' => 'received',
    ]);

    $response = $this->actingAs($recruiterUser)->post(
        route('recruiter.applications.status', $application),
        ['status' => 'pre_selected', 'comment' => 'Profil intéressant']
    );

    expect($application->fresh()->status)->toBe('pre_selected');
    $this->assertDatabaseHas('application_status_history', [
        'application_id' => $application->id,
        'from_status' => 'received',
        'to_status' => 'pre_selected',
    ]);
});
