<?php

use App\Models\Candidate;
use App\Models\User;
use App\Services\ElasticsearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('chaque lien interne du tableau de bord candidat s\'ouvre en GET', function () {
    $this->mock(ElasticsearchService::class)->shouldIgnoreMissing();
    $user = User::factory()->create(['role' => 'candidate', 'email_verified_at' => now()]);
    Candidate::factory()->create(['user_id' => $user->id]);

    $html = $this->actingAs($user)->get(route('candidate.dashboard'))->assertOk()->getContent();

    preg_match_all('#href="(http://localhost[^"\#]*)"#', $html, $m);
    $links = array_unique(array_filter($m[1], fn ($url) => ! str_contains($url, '/deconnexion')));
    expect($links)->not->toBeEmpty();

    foreach ($links as $url) {
        $status = $this->actingAs($user)->get($url)->getStatusCode();
        expect($status)->not->toBe(405, "$url : méthode non autorisée")
            ->and($status)->toBeLessThan(500, "$url : erreur $status");
    }

    expect($html)->toContain('href="'.route('candidate.cv.index').'"');
});

test('la recherche reste affichable si Elasticsearch ne répond pas', function () {
    $this->mock(ElasticsearchService::class)
        ->shouldReceive('searchJobs')->andThrow(new RuntimeException('connexion refusée'));

    $this->get(route('search'))
        ->assertOk()
        ->assertSee('La recherche est momentanément indisponible');
});
