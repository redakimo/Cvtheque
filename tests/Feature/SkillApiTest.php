<?php

use App\Console\Commands\BuildAgensiSkill;
use App\Models\Candidate;
use App\Models\Company;
use App\Models\JobOffer;
use App\Models\Recruiter;
use App\Models\Skill;
use App\Models\User;
use App\Services\ElasticsearchService;
use App\Services\MatchingService;
use App\Support\SkillCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->mock(ElasticsearchService::class)->shouldIgnoreMissing();
    SkillCatalog::flush();

    $this->user = User::factory()->create(['role' => 'candidate', 'email_verified_at' => now()]);
    $recruiter = Recruiter::factory()->create(['company_id' => Company::factory()->create(['name' => 'Atlas Digital'])->id]);
    $this->offer = JobOffer::factory()->create([
        'status' => 'published', 'published_at' => now(), 'title' => 'Développeur Laravel',
        'description' => '<p>Équipe produit à Casablanca.</p>', 'city' => 'Casablanca', 'country' => 'Maroc',
        'remote' => false, 'remote_type' => 'on_site', 'experience_years_min' => 3, 'experience_years_max' => 5,
        'recruiter_id' => $recruiter->id, 'company_id' => $recruiter->company_id,
    ]);
    $this->offer->skills()->attach(SkillCatalog::resolve('Laravel')->id, ['required' => true]);
    $this->offer->skills()->attach(SkillCatalog::resolve('React')->id, ['required' => true]);
    $this->offer->skills()->attach(SkillCatalog::resolve('Docker')->id, ['required' => false]);

    $this->draft = JobOffer::factory()->create([
        'status' => 'draft', 'title' => 'Offre brouillon Laravel',
        'recruiter_id' => $recruiter->id, 'company_id' => $recruiter->company_id,
    ]);
});

function skillToken($test, array $abilities = ['skill:use'])
{
    Sanctum::actingAs($test->user, $abilities);
}

test('l\'API exige un jeton avec la capacité skill:use', function () {
    $this->getJson(route('api.v1.skill.jobs'))->assertUnauthorized();

    skillToken($this, ['other']);
    $this->getJson(route('api.v1.skill.jobs'))->assertForbidden();

    skillToken($this);
    $this->getJson(route('api.v1.skill.jobs'))->assertOk();
});

test('seules les offres publiées sont listées, avec leurs compétences', function () {
    skillToken($this);

    $jobs = $this->getJson(route('api.v1.skill.jobs', ['q' => 'LARAVEL']))->assertOk()->json('jobs');

    expect($jobs)->toHaveCount(1)
        ->and($jobs[0])->toMatchArray([
            'id' => $this->offer->id, 'title' => 'Développeur Laravel', 'company' => 'Atlas Digital',
            'required_skills' => ['Laravel', 'React'], 'optional_skills' => ['Docker'],
        ])
        ->and($jobs[0])->not->toHaveKey('recruiter_id');

    $this->getJson(route('api.v1.skill.job', $this->offer->id))->assertOk()
        ->assertJsonPath('job.description', 'Équipe produit à Casablanca.');
    $this->getJson(route('api.v1.skill.job', $this->draft->id))->assertNotFound();
});

test('le calcul de compatibilité suit la méthode de la plateforme sans rien enregistrer', function () {
    skillToken($this);
    $skills = Skill::count();
    $candidates = Candidate::count();

    $profile = [
        'skills' => ['laravel', 'Postgres', 'Kubernetes'],
        'experience_years' => 2,
        'city' => 'Rabat', 'country' => 'Maroc',
        'availability' => 'immediate',
        'name' => 'Ne doit pas être utilisé',
    ];

    $report = $this->postJson(route('api.v1.skill.match'), ['profile' => $profile, 'job_id' => $this->offer->id])
        ->assertOk()
        ->assertJsonPath('method', 'saw-matching-v2')
        ->assertJsonPath('job.id', $this->offer->id)
        ->json('report');

    // Laravel déclaré, React manquant (obligatoires) ; Docker déduit de Kubernetes (souhaitée)
    expect($report['criteria']['skills'])->toMatchArray([
        'score' => 50,
        'matched_skills' => ['Laravel'],
        'implied_skills' => ['Docker (déduite de Kubernetes, compte pour moitié)'],
        'missing_required_skills' => ['React'],
    ])
        ->and($report['criteria']['experience']['score'])->toBe(67)
        ->and($report['criteria']['location']['score'])->toBe(50)
        ->and($report['criteria']['availability']['score'])->toBe(100)
        ->and($report['criteria']['salary']['score'])->toBeNull()
        // Salaire non évalué : (50×40 + 67×25 + 50×15 + 100×10) / 90 = 60,3
        ->and($report['score'])->toBe(60)
        ->and(Skill::count())->toBe($skills)
        ->and(Candidate::count())->toBe($candidates);
});

test('une offre décrite peut être évaluée, et les entrées sont validées', function () {
    skillToken($this);

    $this->postJson(route('api.v1.skill.match'), [
        'profile' => ['skills' => ['Vue']],
        'job' => ['required_skills' => ['Vue.js', 'JavaScript'], 'remote' => true],
    ])->assertOk()
        ->assertJsonPath('job', null)
        ->assertJsonPath('report.criteria.skills.score', 75)
        ->assertJsonPath('report.criteria.location.score', 100);

    $this->postJson(route('api.v1.skill.match'), ['profile' => ['skills' => ['PHP']]])
        ->assertUnprocessable()->assertJsonValidationErrors(['job_id', 'job']);
    $this->postJson(route('api.v1.skill.match'), ['profile' => ['skills' => ['PHP']], 'job_id' => $this->draft->id])
        ->assertNotFound();
});

test('les noms de compétences sont normalisés, avec les compétences déduites', function () {
    skillToken($this);

    $this->postJson(route('api.v1.skill.skills.normalize'), ['skills' => ['k8s', 'reactjs', 'Laravel']])
        ->assertOk()
        ->assertJsonPath('skills', ['Kubernetes', 'React', 'Laravel'])
        ->assertJsonFragment(['skill' => 'Docker', 'via' => 'Kubernetes'])
        ->assertJsonFragment(['skill' => 'PHP', 'via' => 'Laravel']);

    $this->postJson(route('api.v1.skill.skills.normalize'), ['text' => 'Nous cherchons un profil Laravel et Docker.'])
        ->assertOk()->assertJsonPath('skills', ['Laravel', 'Docker']);
});

test('l\'utilisateur crée un jeton limité à la skill, affiché une seule fois, et le révoque', function () {
    $this->actingAs($this->user)->post(route('account.api-tokens.store'), ['name' => 'Claude Code'])
        ->assertRedirect(route('account.api-tokens.index'));

    $token = $this->user->tokens()->sole();
    expect($token->abilities)->toBe(['skill:use'])
        ->and($token->expires_at->isAfter(now()->addMonths(11)))->toBeTrue();

    $page = $this->get(route('account.api-tokens.index'))->assertOk()->assertSee('Claude Code');
    expect($page->getContent())->toMatch('/\d+\|[A-Za-z0-9]{40}/');
    // Plus affiché ensuite
    expect($this->get(route('account.api-tokens.index'))->getContent())->not->toMatch('/\d+\|[A-Za-z0-9]{40}/');

    $other = User::factory()->create(['role' => 'recruiter', 'email_verified_at' => now()]);
    $this->actingAs($other)->delete(route('account.api-tokens.destroy', $token->id))->assertNotFound();

    $this->actingAs($this->user)->delete(route('account.api-tokens.destroy', $token->id))->assertRedirect();
    expect($this->user->tokens()->count())->toBe(0);
});

test('le nombre de jetons est limité', function () {
    foreach (range(1, 5) as $i) {
        $this->user->createToken("t{$i}", ['skill:use']);
    }

    $this->actingAs($this->user)->post(route('account.api-tokens.store'), ['name' => 'sixième'])
        ->assertSessionHasErrors('name');
    expect($this->user->tokens()->count())->toBe(5);
});

describe('paquet Agensi', function () {
    test('la taxonomie de la skill est à jour', function () {
        $this->artisan('agensi:build-skill', ['--check' => true])->assertSuccessful();
    });

    test('le zip a un dossier racine, un SKILL.md valide et seulement des fichiers texte', function () {
        $zipPath = sys_get_temp_dir().'/saw-recruitment-test.zip';
        $this->artisan('agensi:build-skill', ['--output' => $zipPath])->assertSuccessful();

        $zip = new ZipArchive;
        expect($zip->open($zipPath))->toBeTrue();
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = $zip->getNameIndex($i);
        }
        $skillMd = $zip->getFromName('saw-recruitment/SKILL.md');
        $zip->close();
        File::delete($zipPath);

        expect($names)->each->toStartWith('saw-recruitment/')
            ->and($names)->toContain('saw-recruitment/scripts/match_profile.py', 'saw-recruitment/references/skills-taxonomy.md')
            ->and(collect($names)->every(fn ($n) => preg_match('/\.(md|py|json)$/', $n)))->toBeTrue()
            ->and($skillMd)->toMatch('/\A---\nname: saw-recruitment\ndescription: .*Use when.*\n---\n/s');
    });

    test('la méthode documentée reprend les poids de la plateforme', function () {
        $doc = File::get(BuildAgensiSkill::sourcePath('references/scoring-method.md'));
        $script = File::get(BuildAgensiSkill::sourcePath('scripts/match_profile.py'));

        foreach (MatchingService::WEIGHTS as $criterion => $weight) {
            expect($doc)->toContain("| {$criterion} | {$weight} |")
                ->and($script)->toContain("\"{$criterion}\": {$weight}");
        }
        expect($script)->toContain('IMPLIED_CREDIT = '.MatchingService::IMPLIED_CREDIT)
            ->and($doc)->toContain('saw-matching-v'.MatchingService::VERSION);
    });

    test('le script hors ligne donne les mêmes notes que l\'API', function () {
        if (! Process::run('python3 --version')->successful()) {
            $this->markTestSkipped('python3 absent');
        }
        skillToken($this);

        $cases = [
            [
                ['skills' => ['Laravel', 'Kubernetes', 'postgres'], 'experience_years' => 2, 'city' => 'Rabat', 'country' => 'Maroc', 'availability' => '2_months',
                    'salary' => ['min' => 20000, 'currency' => 'MAD', 'period' => 'monthly']],
                ['required_skills' => ['PHP', 'Laravel', 'React'], 'optional_skills' => ['Docker', 'SQL'], 'experience_years_min' => 3,
                    'city' => 'Casablanca', 'country' => 'Maroc', 'salary' => ['min' => 12000, 'max' => 18000]],
            ],
            [
                ['skills' => ['Next.js'], 'experience_years' => 7, 'city' => 'Fès', 'open_to_relocation' => true],
                ['required_skills' => ['JavaScript', 'TypeScript'], 'city' => 'fes', 'experience_years_min' => 0],
            ],
            [
                ['skills' => ['Python'], 'country' => 'France', 'salary' => ['min' => 3000, 'currency' => 'EUR']],
                ['optional_skills' => ['Django', 'Python'], 'city' => 'Tanger', 'country' => 'Maroc', 'salary' => ['max' => 15000]],
            ],
        ];

        $dir = sys_get_temp_dir().'/saw-skill-parity';
        File::ensureDirectoryExists($dir);

        foreach ($cases as $i => [$profile, $job]) {
            $api = $this->postJson(route('api.v1.skill.match'), ['profile' => $profile, 'job' => $job])->assertOk()->json('report');

            File::put("{$dir}/profile.json", json_encode($profile));
            File::put("{$dir}/job.json", json_encode($job));
            $run = Process::run(['python3', BuildAgensiSkill::sourcePath('scripts/match_profile.py'), '--profile', "{$dir}/profile.json", '--job', "{$dir}/job.json"]);
            expect($run->successful())->toBeTrue($run->errorOutput());
            $offline = json_decode($run->output(), true);

            expect($offline['score'])->toBe($api['score'], "cas {$i} : note globale");
            foreach ($api['criteria'] as $key => $criterion) {
                expect($offline['criteria'][$key]['score'])->toBe($criterion['score'], "cas {$i} : {$key}");
            }
        }

        File::deleteDirectory($dir);
    });
});
