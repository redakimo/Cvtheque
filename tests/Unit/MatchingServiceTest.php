<?php

use App\Models\Candidate;
use App\Models\Experience;
use App\Models\JobOffer;
use App\Models\Skill;
use App\Services\MatchingService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->service = new MatchingService();
});

test('matching score is between 0 and 100', function () {
    $candidate = Candidate::factory()->make([
        'city' => 'Casablanca',
        'availability' => 'immediate',
        'contract_type' => 'cdi',
        'salary_min' => 15000,
        'salary_max' => 20000,
    ]);
    $candidate->setRelation('skills', collect());
    $candidate->setRelation('experiences', collect());

    $job = JobOffer::factory()->make([
        'city' => 'Casablanca',
        'contract_type' => 'cdi',
        'salary_min' => 14000,
        'salary_max' => 22000,
        'remote' => false,
        'experience_years_min' => 2,
    ]);
    $job->setRelation('skills', collect());

    $result = $this->service->computeScore($candidate, $job);

    expect($result['score'])->toBeGreaterThanOrEqual(0)
        ->toBeLessThanOrEqual(100);

    expect($result)->toHaveKey('details')
        ->toHaveKey('score');
});

test('skills matching scores 100 when candidate has all required skills', function () {
    $skill = Skill::factory()->make(['id' => 1, 'name' => 'PHP']);

    $candidate = Candidate::factory()->make();
    $candidateSkills = collect([$skill]);
    $candidateSkills[0]->pivot = (object) ['level' => 'advanced', 'years' => 3];
    $candidate->setRelation('skills', $candidateSkills);
    $candidate->setRelation('experiences', collect());

    $job = JobOffer::factory()->make(['remote' => false, 'experience_years_min' => 0]);
    $jobSkills = collect([$skill]);
    $jobSkills[0]->pivot = (object) ['required' => true];
    $job->setRelation('skills', $jobSkills);

    $result = $this->service->computeScore($candidate, $job);

    expect($result['details']['criteria']['skills']['score'])->toBe(100);
});

test('location score is 100 for remote jobs', function () {
    $candidate = Candidate::factory()->make(['city' => 'Marrakech', 'open_to_relocation' => false]);
    $candidate->setRelation('skills', collect());
    $candidate->setRelation('experiences', collect());

    $job = JobOffer::factory()->make(['remote' => true, 'experience_years_min' => null]);
    $job->setRelation('skills', collect());

    $result = $this->service->computeScore($candidate, $job);

    expect($result['details']['criteria']['location']['score'])->toBe(100);
});

test('availability score is 100 for immediate availability', function () {
    $candidate = Candidate::factory()->make(['availability' => 'immediate']);
    $candidate->setRelation('skills', collect());
    $candidate->setRelation('experiences', collect());

    $job = JobOffer::factory()->make(['remote' => true, 'experience_years_min' => null]);
    $job->setRelation('skills', collect());

    $result = $this->service->computeScore($candidate, $job);

    expect($result['details']['criteria']['availability']['score'])->toBe(100);
});

test('matching returns correct structure', function () {
    $candidate = Candidate::factory()->make(['availability' => 'immediate']);
    $candidate->setRelation('skills', collect());
    $candidate->setRelation('experiences', collect());

    $job = JobOffer::factory()->make(['remote' => true, 'experience_years_min' => null]);
    $job->setRelation('skills', collect());

    $result = $this->service->computeScore($candidate, $job);

    expect($result)->toHaveKeys(['score', 'details']);
    expect($result['details']['criteria'])->toHaveKeys(['skills', 'experience', 'location', 'availability', 'salary']);
    foreach ($result['details']['criteria'] as $key => $detail) {
        expect($detail)->toHaveKeys(['score', 'weight']);
    }
});
