<?php

use App\Models\Candidate;
use App\Models\Company;
use App\Models\ExternalJob;
use App\Models\JobOffer;
use App\Models\Recruiter;
use App\Models\User;
use App\Services\ElasticsearchService;
use App\Services\ExternalJobs\ExternalJobService;
use App\Support\SkillCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function remotiveJob(array $overrides = []): array
{
    return $overrides + [
        'id' => 1001,
        'url' => 'https://remotive.com/remote-jobs/software-dev/laravel-developer-1001',
        'title' => 'Senior Laravel Developer',
        'company_name' => 'Acme',
        'category' => 'Software Development',
        'job_type' => 'full_time',
        'publication_date' => '2026-12-18T10:00:00',
        'candidate_required_location' => 'Worldwide',
        'salary' => '$60k - $80k',
        'description' => '<p>We use <b>Laravel</b>, Vue.js and PostgreSQL.</p><p>Experience with Kubernetes and Go is a plus.</p>',
    ];
}

function joobleJob(array $overrides = []): array
{
    return $overrides + [
        'id' => 555,
        'title' => 'Développeur React',
        'location' => 'Casablanca',
        'snippet' => 'Nous cherchons un développeur React et TypeScript.',
        'salary' => '',
        'source' => 'example.ma',
        'type' => 'CDI',
        'link' => 'https://ma.jooble.org/jdp/555',
        'company' => 'Atlas Digital',
        'updated' => '2026-12-19T08:00:00.0000000',
    ];
}

beforeEach(function () {
    $this->mock(ElasticsearchService::class)->shouldIgnoreMissing();
    config([
        'external_jobs.sources.remotive.enabled' => true,
        'external_jobs.sources.jooble.api_key' => null,
    ]);
    SkillCatalog::flush();
    foreach (['Laravel', 'Vue.js', 'PostgreSQL', 'Kubernetes', 'Go', 'React', 'TypeScript', 'PHP'] as $name) {
        SkillCatalog::resolve($name);
    }

    $this->user = User::factory()->create(['role' => 'candidate', 'email_verified_at' => now()]);
    $this->candidate = Candidate::factory()->create(['user_id' => $this->user->id, 'headline' => 'Développeur PHP', 'city' => 'Rabat']);
});

test('l\'import Remotive enregistre les offres, leur extrait et les compétences repérées', function () {
    Http::fakeSequence('remotive.com/*')
        ->push(['job-count' => 1, 'jobs' => [remotiveJob()]])
        ->push(['job-count' => 1, 'jobs' => [remotiveJob(['title' => 'Lead Laravel Developer'])]]);

    $this->artisan('external-jobs:import')->expectsOutputToContain('remotive : 1 offre(s)')->assertSuccessful();

    $job = ExternalJob::sole();
    expect($job->source)->toBe('remotive')
        ->and($job->remote)->toBeTrue()
        ->and($job->excerpt)->toBe('We use Laravel , Vue.js and PostgreSQL. Experience with Kubernetes and Go is a plus.')
        // « Go » est ignoré : trop ambigu dans un texte en anglais
        ->and($job->skill_keys)->toEqualCanonicalizing(['laravel', 'vuejs', 'postgresql', 'kubernetes']);

    Http::assertSent(fn (Request $r) => str_contains($r->url(), 'category=software-dev'));

    // Un second import met à jour la même ligne
    $this->artisan('external-jobs:import')->assertSuccessful();
    expect(ExternalJob::count())->toBe(1)->and(ExternalJob::first()->title)->toBe('Lead Laravel Developer');
});

test('une offre au lien non http est ignorée sans bloquer l\'import', function () {
    Http::fake(['remotive.com/*' => Http::response(['jobs' => [
        remotiveJob(['id' => 1, 'url' => 'javascript:alert(1)']),
        remotiveJob(['id' => 2]),
    ]])]);

    $this->artisan('external-jobs:import')->assertSuccessful();

    expect(ExternalJob::pluck('external_id')->all())->toBe(['2']);
});

test('une source en erreur fait échouer la commande sans exception', function () {
    Http::fake(['remotive.com/*' => Http::response('Too many requests', 429)]);

    $this->artisan('external-jobs:import')->expectsOutputToContain('Remotive a répondu 429')->assertFailed();
});

test('la page liste les offres avec la source, un lien sortant et la comparaison des compétences', function () {
    $this->candidate->skills()->attach(SkillCatalog::resolve('Laravel')->id, ['level' => 'advanced']);
    Http::fake(['remotive.com/*' => Http::response(['jobs' => [remotiveJob()]])]);
    $this->artisan('external-jobs:import');
    Http::fake(); // plus aucun appel attendu à l'affichage

    $this->actingAs($this->user)->get(route('candidate.external-jobs.index'))
        ->assertOk()
        ->assertSee('Senior Laravel Developer')
        ->assertSee('via Remotive')
        ->assertSee('rel="noopener noreferrer nofollow"', false)
        ->assertSee('href="https://remotive.com/remote-jobs/software-dev/laravel-developer-1001"', false)
        ->assertSee('name="robots" content="noindex, nofollow"', false)
        ->assertSee('1 sur 4 correspondent à votre profil');

    Http::assertNothingSent();
});

test('la recherche filtre sans tenir compte de la casse', function () {
    Http::fake(['remotive.com/*' => Http::response(['jobs' => [
        remotiveJob(['id' => 1, 'title' => 'Senior Laravel Developer']),
        remotiveJob(['id' => 2, 'title' => 'Data Engineer', 'description' => 'Python, Spark']),
    ]])]);
    $this->artisan('external-jobs:import');

    $this->actingAs($this->user)->get(route('candidate.external-jobs.index', ['q' => 'LARAVEL']))
        ->assertOk()
        ->assertSee('Senior Laravel Developer')
        ->assertDontSee('Data Engineer')
        ->assertSee('1 offre(s) trouvée(s)');
});

test('Jooble n\'est appelé que sur recherche, avec seulement mots-clés et lieu, puis mis en cache', function () {
    config(['external_jobs.sources.jooble.api_key' => 'test-key']);
    Http::fake(['jooble.org/*' => Http::response(['totalCount' => 1, 'jobs' => [joobleJob()]])]);

    // Première visite sans recherche : aucun appel
    $this->actingAs($this->user)->get(route('candidate.external-jobs.index'))->assertOk();
    Http::assertNothingSent();

    $this->actingAs($this->user)->get(route('candidate.external-jobs.index', ['q' => 'React', 'lieu' => 'Casablanca']))
        ->assertOk()
        ->assertSee('Développeur React')
        ->assertSee('via Jooble');

    Http::assertSent(fn (Request $r) => $r->url() === 'https://jooble.org/api/test-key'
        && $r->method() === 'POST'
        && $r['keywords'] === 'React'
        && $r['location'] === 'Casablanca'
        && ! str_contains(json_encode($r->data()), $this->user->email));

    // Même recherche : servie par le cache, sans nouvel appel
    $this->actingAs($this->user)->get(route('candidate.external-jobs.index', ['q' => 'react', 'lieu' => 'casablanca']))->assertOk();
    Http::assertSentCount(1);

    expect(ExternalJob::sole()->skill_keys)->toEqualCanonicalizing(['react', 'typescript']);
});

test('le quota journalier Jooble n\'est jamais dépassé', function () {
    config(['external_jobs.sources.jooble.api_key' => 'test-key', 'external_jobs.sources.jooble.daily_limit' => 2]);
    Http::fake(['jooble.org/*' => Http::response(['jobs' => []])]);

    foreach (['php', 'java', 'python', 'react'] as $q) {
        $this->actingAs($this->user)->get(route('candidate.external-jobs.index', ['q' => $q]))->assertOk();
    }

    Http::assertSentCount(2);
    $this->actingAs($this->user)->get(route('candidate.external-jobs.index', ['q' => 'ruby']))
        ->assertSee('La source Jooble n&#039;a pas pu être interrogée', false);
});

test('les offres externes sont réservées aux candidats et purgées après 30 jours', function () {
    $recruiter = Recruiter::factory()->create(['company_id' => Company::factory()->create()->id]);
    $this->actingAs($recruiter->user)->get(route('candidate.external-jobs.index'))->assertForbidden();

    ExternalJob::create(['source' => 'remotive', 'external_id' => 'old', 'title' => 'Ancienne', 'url' => 'https://remotive.com/x', 'fetched_at' => now()->subDays(31)]);
    ExternalJob::create(['source' => 'remotive', 'external_id' => 'new', 'title' => 'Récente', 'url' => 'https://remotive.com/y', 'fetched_at' => now()]);

    $this->artisan('model:prune', ['--model' => [ExternalJob::class]])->assertSuccessful();

    expect(ExternalJob::pluck('external_id')->all())->toBe(['new']);
});

test('une offre CVthèque publiée porte des données JobPosting, sans salaire masqué', function () {
    $recruiter = Recruiter::factory()->create(['company_id' => Company::factory()->create(['name' => 'Atlas'])->id]);
    $job = JobOffer::factory()->create([
        'recruiter_id' => $recruiter->id,
        'company_id' => $recruiter->company_id,
        'title' => 'Développeur Laravel',
        'description' => "Ligne 1\n<script>alert(1)</script>",
        'contract_type' => 'cdi',
        'city' => 'Rabat',
        'country' => 'Maroc',
        'remote_type' => 'on_site',
        'salary_visible' => false,
        'status' => 'published',
    ]);

    $html = $this->get(route('jobs.show', $job))->assertOk()->getContent();
    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
    $data = json_decode($m[1], true);

    expect($data['@type'])->toBe('JobPosting')
        ->and($data['employmentType'])->toBe('FULL_TIME')
        ->and($data['hiringOrganization']['name'])->toBe('Atlas')
        ->and($data['jobLocation']['address']['addressCountry'])->toBe('MA')
        ->and($data)->not->toHaveKey('baseSalary')
        ->and($m[1])->not->toContain('<script>');
});

test('les noms ambigus ne sont repérés qu\'avec leur ponctuation', function () {
    SkillCatalog::resolve('.NET');
    SkillCatalog::flush();

    expect(SkillCatalog::findIn('A net salary, go for it. Strong .NET and Golang skills, Node.js, C# and Spring Boot.'))
        ->toEqualCanonicalizing(['net', 'go', 'nodejs', 'c#', 'springboot']);

    expect(SkillCatalog::findIn('Net income: we go remote.'))->toBe([]);
});
