<?php

use App\Models\Candidate;
use App\Models\Company;
use App\Models\Experience;
use App\Models\Recruiter;
use App\Models\User;
use App\Services\ElasticsearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->mock(ElasticsearchService::class)->shouldIgnoreMissing();
    $this->user = User::factory()->create(['role' => 'candidate', 'email_verified_at' => now()]);
    $this->candidate = Candidate::factory()->create(['user_id' => $this->user->id, 'privacy_level' => 'public']);
});

function experiencePayload(array $overrides = []): array
{
    return $overrides + [
        '_form' => 'experiences-new',
        'position' => 'Développeur full stack',
        'company_name' => 'Atlas Digital',
        'sector' => 'Services numériques',
        'location' => 'Casablanca',
        'employment_type' => 'cdi',
        'start' => '2021-03',
        'end' => '2024-06',
        'description' => 'Développement d\'applications Laravel.',
        'achievements' => "Migration vers PostgreSQL\n\nMise en place de la CI",
    ];
}

test('le candidat ajoute une expérience avec tous ses attributs', function () {
    $this->actingAs($this->user)
        ->post(route('candidate.profile.items.store', 'experiences'), experiencePayload())
        ->assertRedirect(route('candidate.profile.edit').'#experiences')
        ->assertSessionHasNoErrors();

    $exp = $this->candidate->experiences()->sole();
    expect($exp->sector)->toBe('Services numériques')
        ->and($exp->start_date->format('Y-m-d'))->toBe('2021-03-01')
        ->and($exp->end_date->format('Y-m-d'))->toBe('2024-06-01')
        ->and($exp->current)->toBeFalse()
        ->and($exp->achievements)->toBe(['Migration vers PostgreSQL', 'Mise en place de la CI'])
        ->and($this->candidate->fresh()->profile_completion)->toBeGreaterThan(0);
});

test('un poste actuel n\'a pas de date de fin, sinon la date de fin est obligatoire', function () {
    $this->actingAs($this->user)
        ->post(route('candidate.profile.items.store', 'experiences'), experiencePayload(['current' => '1', 'end' => '2024-01']));
    expect($this->candidate->experiences()->sole()->end_date)->toBeNull();

    $this->actingAs($this->user)
        ->from(route('candidate.profile.edit'))
        ->post(route('candidate.profile.items.store', 'experiences'), experiencePayload(['end' => '']))
        ->assertSessionHasErrors(['end'], null, 'experiences-new');

    $this->actingAs($this->user)
        ->post(route('candidate.profile.items.store', 'experiences'), experiencePayload(['start' => '2024-01', 'end' => '2023-01']))
        ->assertSessionHasErrors(['end'], null, 'experiences-new');

    expect($this->candidate->experiences()->count())->toBe(1);
});

test('les stages forment une section à part', function () {
    $this->actingAs($this->user)->post(route('candidate.profile.items.store', 'stages'), experiencePayload([
        '_form' => 'stages-new', 'position' => 'Stage PFE : plateforme de recrutement', 'employment_type' => 'stage_pfe',
        'start' => '2023-02', 'end' => '2023-06',
    ]))->assertSessionHasNoErrors();

    // Un type de contrat n'est pas accepté comme type de stage, et inversement
    $this->actingAs($this->user)->post(route('candidate.profile.items.store', 'stages'), experiencePayload(['employment_type' => 'cdi']))
        ->assertSessionHasErrors(['employment_type'], null, 'stages-new');
    $this->actingAs($this->user)->post(route('candidate.profile.items.store', 'experiences'), experiencePayload(['employment_type' => 'stage']))
        ->assertSessionHasErrors(['employment_type'], null, 'experiences-new');

    $stage = $this->candidate->experiences()->sole();
    expect($stage->isInternship())->toBeTrue();

    // Un stage ne se modifie pas par la section « expériences »
    $this->actingAs($this->user)->put(route('candidate.profile.items.update', ['experiences', $stage->id]), experiencePayload())->assertNotFound();

    $html = $this->actingAs($this->user)->get(route('candidate.profile.show'))->assertOk()->getContent();
    expect($html)->toContain('Stages')->toContain('Stage de fin d&#039;études (PFE)')->toContain('Stage PFE : plateforme de recrutement');
});

test('diplômes, formations, projets et langues s\'ajoutent avec leurs attributs', function () {
    $as = $this->actingAs($this->user);

    $as->post(route('candidate.profile.items.store', 'diplomes'), [
        '_form' => 'diplomes-new', 'degree' => 'Diplôme d\'ingénieur d\'État', 'level' => 'bac+5', 'school' => 'ENSIAS',
        'field_of_study' => 'Génie logiciel', 'start_year' => 2016, 'end_year' => 2019, 'grade' => 'Bien',
    ])->assertSessionHasNoErrors();

    $as->post(route('candidate.profile.items.store', 'formations'), [
        '_form' => 'formations-new', 'kind' => 'training', 'name' => 'Gestion de projet Agile', 'issuer' => 'OFPPT',
        'issued_at' => '2022-05', 'duration_hours' => 40,
    ])->assertSessionHasNoErrors();

    $as->post(route('candidate.profile.items.store', 'projets'), [
        '_form' => 'projets-new', 'name' => 'CVthèque', 'technologies' => 'Laravel, Vue.js , ,PostgreSQL', 'start' => '2024-01', 'current' => '1',
    ])->assertSessionHasNoErrors();

    $as->post(route('candidate.profile.items.store', 'langues'), ['_form' => 'langues-new', 'name' => 'Anglais', 'level' => 'c1'])
        ->assertSessionHasNoErrors();

    $c = $this->candidate->fresh(['educations', 'certifications', 'projects', 'languages']);
    expect($c->educations->sole()->only(['level', 'grade', 'end_year']))->toBe(['level' => 'bac+5', 'grade' => 'Bien', 'end_year' => 2019])
        ->and($c->certifications->sole()->only(['kind', 'duration_hours']))->toBe(['kind' => 'training', 'duration_hours' => 40])
        ->and($c->certifications->sole()->issued_at->format('Y-m-d'))->toBe('2022-05-01')
        ->and($c->projects->sole()->technologies)->toBe(['Laravel', 'Vue.js', 'PostgreSQL'])
        ->and($c->languages->sole()->level)->toBe('c1');

    $this->actingAs($this->user)->get(route('candidate.profile.show'))
        ->assertOk()
        ->assertSee('Bac+5 (Master, ingénieur)')
        ->assertSee('Gestion de projet Agile')
        ->assertSee('OFPPT · 05/2022 · 40 h')
        ->assertSee('C1 — Avancé');
});

test('les saisies invalides sont refusées', function () {
    $as = $this->actingAs($this->user);

    $as->post(route('candidate.profile.items.store', 'diplomes'), ['_form' => 'diplomes-new', 'degree' => 'Licence', 'school' => 'FST', 'start_year' => 2020, 'end_year' => 2018])
        ->assertSessionHasErrors(['end_year'], null, 'diplomes-new');

    $as->post(route('candidate.profile.items.store', 'formations'), ['_form' => 'formations-new', 'kind' => 'certification', 'name' => 'X', 'credential_url' => 'javascript:alert(1)'])
        ->assertSessionHasErrors(['credential_url'], null, 'formations-new');

    $as->post(route('candidate.profile.items.store', 'langues'), ['_form' => 'langues-new', 'name' => 'Arabe', 'level' => 'native']);
    $as->post(route('candidate.profile.items.store', 'langues'), ['_form' => 'langues-new', 'name' => ' arabe ', 'level' => 'c2'])
        ->assertSessionHasErrors(['name'], null, 'langues-new');

    expect($this->candidate->languages()->count())->toBe(1)
        ->and($this->candidate->educations()->count())->toBe(0)
        ->and($this->candidate->certifications()->count())->toBe(0);
});

test('l\'erreur s\'affiche dans le formulaire envoyé, qui reste ouvert', function () {
    $this->actingAs($this->user)
        ->from(route('candidate.profile.edit'))
        ->followingRedirects()
        ->post(route('candidate.profile.items.store', 'diplomes'), ['_form' => 'diplomes-new', 'degree' => 'Licence', 'school' => '', 'start_year' => 2020, 'end_year' => 2023])
        ->assertOk()
        ->assertSee('Le champ établissement est obligatoire.')
        ->assertSee('value="Licence"', false);
});

test('les compétences saisies librement sont normalisées et modifiables', function () {
    $as = $this->actingAs($this->user);

    $as->post(route('candidate.profile.skills.store'), ['_form' => 'skills-new', 'name' => 'postgres', 'level' => 'intermediate', 'years' => 2])
        ->assertSessionHasNoErrors();
    $skill = $this->candidate->skills()->sole();
    expect($skill->name)->toBe('PostgreSQL');

    // Seconde saisie de la même compétence : niveau mis à jour, pas de doublon
    $as->post(route('candidate.profile.skills.store'), ['_form' => 'skills-new', 'name' => 'PostgreSQL', 'level' => 'advanced']);
    expect($this->candidate->skills()->count())->toBe(1)
        ->and($this->candidate->skills()->sole()->pivot->level)->toBe('advanced');

    $as->put(route('candidate.profile.skills.update', $skill), ['level' => 'expert', 'years' => 5])->assertSessionHasNoErrors();
    expect($this->candidate->skills()->sole()->pivot->only(['level', 'years']))->toBe(['level' => 'expert', 'years' => 5]);

    $as->delete(route('candidate.profile.skills.destroy', $skill))->assertRedirect();
    expect($this->candidate->skills()->count())->toBe(0);
    $as->delete(route('candidate.profile.skills.destroy', $skill))->assertNotFound();
});

test('un candidat ne peut modifier ni supprimer le parcours d\'un autre', function () {
    $other = Candidate::factory()->create(['user_id' => User::factory()->create(['role' => 'candidate'])->id]);
    $exp = $other->experiences()->create(['company_name' => 'X', 'position' => 'Y', 'start_date' => '2020-01-01', 'employment_type' => 'cdi']);
    $lang = $other->languages()->create(['name' => 'Espagnol', 'level' => 'b1']);

    $this->actingAs($this->user)->put(route('candidate.profile.items.update', ['experiences', $exp->id]), experiencePayload())->assertNotFound();
    $this->actingAs($this->user)->delete(route('candidate.profile.items.destroy', ['experiences', $exp->id]))->assertNotFound();
    $this->actingAs($this->user)->delete(route('candidate.profile.items.destroy', ['langues', $lang->id]))->assertNotFound();

    expect(Experience::find($exp->id))->not->toBeNull()->and($lang->fresh())->not->toBeNull();
});

test('la page de modification présente toutes les sections et le recruteur voit le parcours complet', function () {
    $this->candidate->experiences()->create(['company_name' => 'OCP', 'position' => 'Stagiaire data', 'start_date' => '2022-07-01', 'end_date' => '2022-09-01', 'employment_type' => 'stage']);
    $this->candidate->educations()->create(['school' => 'ENSA Agadir', 'degree' => 'Ingénieur', 'level' => 'bac+5', 'start_year' => 2018, 'end_year' => 2023]);

    $this->actingAs($this->user)->get(route('candidate.profile.edit'))
        ->assertOk()
        ->assertSee('id="experiences"', false)
        ->assertSee('id="internships"', false)
        ->assertSee('id="educations"', false)
        ->assertSee('id="trainings"', false)
        ->assertSee('id="skills"', false)
        ->assertSee('id="languages"', false)
        ->assertSee('id="projects"', false)
        ->assertSee('Stagiaire data');

    $recruiter = Recruiter::factory()->create(['company_id' => Company::factory()->create()->id]);
    $this->actingAs($recruiter->user)->get(route('recruiter.candidates.show', $this->candidate))
        ->assertOk()
        ->assertSee('Stagiaire data')
        ->assertSee('ENSA Agadir')
        ->assertSee('Bac+5 (Master, ingénieur)');
});
