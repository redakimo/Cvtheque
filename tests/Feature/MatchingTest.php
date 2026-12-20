<?php

use App\Models\Application;
use App\Models\Candidate;
use App\Models\Company;
use App\Models\JobOffer;
use App\Models\MatchingScore;
use App\Models\Recruiter;
use App\Models\Skill;
use App\Models\User;
use App\Services\ElasticsearchService;
use App\Services\MatchingService;
use App\Support\SkillCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->mock(ElasticsearchService::class)->shouldIgnoreMissing();
    $this->matching = app(MatchingService::class);
    $this->recruiter = Recruiter::factory()->create(['company_id' => Company::factory()->create()->id]);
});

/** Candidat aux attributs déterministes, avec ses compétences (nom => niveau ignoré). */
function makeCandidate(array $skills = [], array $attributes = []): Candidate
{
    $user = User::factory()->create(['role' => 'candidate', 'email_verified_at' => now()]);
    $candidate = Candidate::factory()->create($attributes + [
        'user_id' => $user->id,
        'city' => 'Casablanca',
        'country' => 'Maroc',
        'availability' => 'immediate',
        'salary_min' => null,
        'salary_max' => null,
        'open_to_relocation' => false,
        'privacy_level' => 'public',
    ]);
    foreach ($skills as $name) {
        $candidate->skills()->attach(SkillCatalog::resolve($name)->id, ['level' => 'advanced']);
    }

    return $candidate;
}

/** Offre publiée aux attributs déterministes ; $skills : nom => obligatoire. */
function makeJob(array $skills = [], array $attributes = []): JobOffer
{
    $recruiter = test()->recruiter;
    $job = JobOffer::factory()->create($attributes + [
        'recruiter_id' => $recruiter->id,
        'company_id' => $recruiter->company_id,
        'city' => 'Casablanca',
        'country' => 'Maroc',
        'remote' => false,
        'remote_type' => 'on_site',
        'experience_years_min' => null,
        'experience_years_max' => null,
        'salary_min' => null,
        'salary_max' => null,
        'salary_visible' => true,
        'status' => 'published',
    ]);
    foreach ($skills as $name => $required) {
        $job->skills()->attach(SkillCatalog::resolve($name)->id, ['required' => $required]);
    }

    return $job;
}

test('les variantes d\'écriture d\'une compétence désignent la même ligne', function () {
    $a = SkillCatalog::resolve('Tailwind CSS');
    $b = SkillCatalog::resolve('tailwind');
    $c = SkillCatalog::resolve('postgres');

    expect($b->id)->toBe($a->id)
        ->and($a->name)->toBe('TailwindCSS')
        ->and($c->name)->toBe('PostgreSQL')
        ->and(Skill::count())->toBe(2);

    $created = Skill::create(['name' => 'k8s']);
    expect($created->name)->toBe('Kubernetes')->and($created->normalized_key)->toBe('kubernetes');
});

test('une compétence déduite compte pour moitié et indique son origine', function () {
    $candidate = makeCandidate(['Laravel', 'Docker']);
    $job = makeJob(['PHP' => true, 'Docker' => true, 'Redis' => false]);

    $skills = $this->matching->computeScore($candidate, $job)['details']['criteria']['skills'];

    // Obligatoires : Docker (1) + PHP déduit (0,5) sur 2 → 75 % × 70 ; souhaitées : 0 sur 1
    expect($skills['score'])->toBe(53)
        ->and($skills['matched'])->toBe(['Docker'])
        ->and($skills['implied'])->toBe([['skill' => 'PHP', 'via' => 'Laravel']])
        ->and($skills['missing_required'])->toBe([])
        ->and($skills['missing_optional'])->toBe(['Redis']);
});

test('les expériences qui se chevauchent ne sont comptées qu\'une fois', function () {
    $candidate = makeCandidate();
    $candidate->experiences()->createMany([
        ['company_name' => 'A', 'position' => 'Dev', 'start_date' => '2018-01-01', 'end_date' => '2021-01-01'],
        ['company_name' => 'B', 'position' => 'Freelance', 'start_date' => '2020-01-01', 'end_date' => '2022-01-01'],
        ['company_name' => 'C', 'position' => 'Dev', 'start_date' => '2023-01-01', 'end_date' => '2024-01-01'],
    ]);
    $job = makeJob([], ['experience_years_min' => 6]);

    $experience = $this->matching->computeScore($candidate->fresh(), $job)['details']['criteria']['experience'];

    // 2018-2022 (4 ans) + 2023-2024 (1 an), et non 3 + 2 + 1 = 6
    expect($experience['years'])->toBe(5.0)
        ->and($experience['score'])->toBe(83)
        ->and($experience['reason']['key'])->toBe('matching.experience.below');
});

test('un critère non renseigné est exclu du calcul au lieu d\'être noté', function () {
    $candidate = makeCandidate(['PHP'], ['availability' => '3_months']);
    $job = makeJob(['PHP' => true]);

    $result = $this->matching->computeScore($candidate, $job);
    $criteria = $result['details']['criteria'];

    expect($criteria['experience']['score'])->toBeNull()
        ->and($criteria['salary']['score'])->toBeNull()
        ->and($criteria['salary']['reason']['key'])->toBe('matching.salary.no_candidate_salary')
        // (100 × 40 + 100 × 15 + 50 × 10) / 65
        ->and($result['score'])->toBe(92)
        ->and($result['details']['version'])->toBe(MatchingService::VERSION);
});

test('les prétentions au-dessus de l\'offre baissent le score salaire', function () {
    $candidate = makeCandidate([], ['salary_min' => 22000, 'salary_max' => 25000, 'salary_negotiable' => true]);
    $job = makeJob([], ['salary_min' => 15000, 'salary_max' => 20000]);

    $salary = $this->matching->computeScore($candidate, $job)['details']['criteria']['salary'];

    expect($salary['score'])->toBe(80)
        ->and($salary['reason'])->toBe(['key' => 'matching.salary.above_negotiable', 'params' => ['gap' => 10]]);
});

test('le calcul n\'écrit rien ; seule la commande enregistre les scores', function () {
    $candidate = makeCandidate(['PHP']);
    $job = makeJob(['PHP' => true]);

    $this->matching->computeScore($candidate, $job);
    $this->matching->getTopCandidatesForJob($job);
    expect(MatchingScore::count())->toBe(0);

    makeCandidate(['PHP'], ['privacy_level' => 'anonymous']);
    $this->artisan('matching:compute')->assertSuccessful();

    expect(MatchingScore::count())->toBe(1)
        ->and(MatchingScore::first()->details['criteria']['skills']['matched'])->toBe(['PHP']);
});

test('les profils anonymes ou masqués ne sont jamais proposés aux recruteurs', function () {
    $job = makeJob(['PHP' => true]);
    $public = makeCandidate(['PHP']);
    $restricted = makeCandidate(['Symfony'], ['privacy_level' => 'restricted']);
    makeCandidate(['PHP'], ['privacy_level' => 'anonymous']);
    makeCandidate(['PHP'], ['privacy_level' => 'hidden']);
    makeCandidate(['Python']); // aucune compétence liée à l'offre

    $ids = $this->matching->getTopCandidatesForJob($job)->pluck('candidate.id')->sort()->values()->all();

    expect($ids)->toBe(collect([$public->id, $restricted->id])->sort()->values()->all());
});

test('les offres recommandées partagent au moins une compétence avec le profil', function () {
    $candidate = makeCandidate(['React']);
    $js = makeJob(['JavaScript' => true]);
    $react = makeJob(['React' => true]);
    makeJob(['Java' => true]);
    makeJob(['React' => true], ['status' => 'draft']);

    $jobs = $this->matching->getTopJobsForCandidate($candidate)->pluck('job.id')->all();

    expect($jobs)->toBe([$react->id, $js->id]);
});

test('la candidature enregistre un rapport que recruteur et candidat peuvent lire', function () {
    Notification::fake();
    $candidate = makeCandidate(['Laravel'], ['salary_min' => 30000]);
    $job = makeJob(['PHP' => true, 'Vue.js' => true], ['salary_min' => 15000, 'salary_max' => 20000, 'salary_visible' => false]);

    $this->actingAs($candidate->user)->post(route('candidate.applications.apply', $job))->assertRedirect();
    $application = Application::firstOrFail();

    expect($application->matching_details['criteria']['skills']['implied'])->toBe([['skill' => 'PHP', 'via' => 'Laravel']]);

    $this->actingAs($this->recruiter->user)->get(route('recruiter.applications.show', $application))
        ->assertOk()
        ->assertSee('PHP (via Laravel)')
        ->assertSee('Vue.js')
        ->assertSee('Prétentions supérieures de 50 %')
        ->assertSee('ne classe ni n\'écarte aucune candidature');

    // Rémunération non publiée : le candidat ne voit pas l'écart
    $this->actingAs($candidate->user)->get(route('candidate.applications.show', $application))
        ->assertOk()
        ->assertSee('PHP (via Laravel)')
        ->assertDontSee('Prétentions supérieures')
        ->assertSee('Rémunération de l\'offre non publiée');
});

test('une candidature à l\'ancien format de score reste lisible', function () {
    $candidate = makeCandidate();
    $job = makeJob();
    $application = Application::create([
        'candidate_id' => $candidate->id,
        'job_offer_id' => $job->id,
        'status' => 'received',
        'matching_score' => 64,
        'matching_details' => ['skills' => ['score' => 50, 'weight' => 40], 'salary' => ['score' => 80, 'weight' => 10]],
    ]);

    $this->actingAs($this->recruiter->user)->get(route('recruiter.applications.show', $application))
        ->assertOk()
        ->assertSee('ancienne version du matching')
        ->assertSee('50/100');
});

test('le candidat connecté voit sa compatibilité sur la page de l\'offre', function () {
    $candidate = makeCandidate(['Docker']);
    $job = makeJob(['Docker' => true, 'Kubernetes' => true]);

    $this->actingAs($candidate->user)->get(route('jobs.show', $job))
        ->assertOk()
        ->assertSee('Détail de la compatibilité')
        ->assertSee('Kubernetes');

    auth()->logout();
    $this->get(route('jobs.show', $job))->assertOk()->assertDontSee('Détail de la compatibilité');
});
