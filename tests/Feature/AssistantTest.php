<?php

use App\Models\Application;
use App\Models\AssistantConversation;
use App\Models\Candidate;
use App\Models\Company;
use App\Models\JobOffer;
use App\Models\Recruiter;
use App\Models\User;
use App\Services\Assistant\AssistantClient;
use App\Services\Assistant\AssistantException;
use App\Services\ElasticsearchService;
use App\Support\SkillCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/** Client factice : rejoue des réponses préparées et garde les requêtes reçues. */
class FakeAssistantClient implements AssistantClient
{
    public array $requests = [];

    public function __construct(public array $responses = [])
    {
    }

    public function send(array $request): array
    {
        // Copie profonde : la requête est figée au moment de l'appel
        $this->requests[] = json_decode(json_encode($request), true);
        $next = array_shift($this->responses) ?? throw new LogicException('Aucune réponse préparée.');

        return $next instanceof Closure ? $next($request) : $next;
    }
}

function toolUse(string $id, string $name, array $input = []): array
{
    return [
        'role' => 'assistant',
        'content' => [
            ['type' => 'thinking', 'thinking' => '', 'signature' => "sig-{$id}"],
            ['type' => 'tool_use', 'id' => $id, 'name' => $name, 'input' => $input, 'caller' => null],
        ],
        'stop_reason' => 'tool_use',
    ];
}

function answer(string $text): array
{
    return [
        'role' => 'assistant',
        'content' => [
            ['type' => 'thinking', 'thinking' => '', 'signature' => 'sig-final'],
            ['type' => 'text', 'text' => $text, 'citations' => null],
        ],
        'stop_reason' => 'end_turn',
    ];
}

/** Contenu (décodé) du résultat d'outil transmis dans la dernière requête. */
function lastToolResult(FakeAssistantClient $fake): array
{
    $messages = end($fake->requests)['messages'];
    $result = end($messages)['content'][0];
    expect($result['type'])->toBe('tool_result');

    return $result + ['data' => json_decode($result['content'], true)];
}

function fakeAssistant(array $responses): FakeAssistantClient
{
    $fake = new FakeAssistantClient($responses);
    app()->instance(AssistantClient::class, $fake);

    return $fake;
}

beforeEach(function () {
    $this->mock(ElasticsearchService::class)->shouldIgnoreMissing();
    config([
        'services.anthropic.api_key' => 'test-key',
        'services.anthropic.assistant.enabled' => true,
    ]);
    SkillCatalog::flush();

    $this->user = User::factory()->create([
        'role' => 'candidate', 'email_verified_at' => now(),
        'first_name' => 'Amina', 'last_name' => 'Benali', 'email' => 'amina.benali@example.ma',
    ]);
    $this->candidate = Candidate::factory()->create([
        'user_id' => $this->user->id,
        'headline' => 'Développeuse Laravel',
        'summary' => 'Amina Benali, développeuse web. Contact : amina.benali@example.ma ou 06 12 34 56 78.',
        'phone' => '0612345678',
        'address' => '12 rue des Orangers',
        'city' => 'Rabat',
        'privacy_level' => 'public',
    ]);
    $this->candidate->skills()->attach(SkillCatalog::resolve('Laravel')->id, ['level' => 'advanced']);
});

function startConversation($test, string $message = 'Quelles compétences développer ?')
{
    return $test->actingAs($test->user)->post(route('candidate.assistant.store'), ['message' => $message, 'consent' => '1']);
}

test('désactivé, l\'assistant l\'indique et refuse les questions', function () {
    config(['services.anthropic.assistant.enabled' => false]);

    $this->actingAs($this->user)->get(route('candidate.assistant.index'))
        ->assertOk()->assertSee("n'est pas activé");

    startConversation($this)->assertStatus(503);
    expect(AssistantConversation::count())->toBe(0);
});

test('le consentement est demandé avant toute conversation', function () {
    $fake = fakeAssistant([]);

    $this->actingAs($this->user)->post(route('candidate.assistant.store'), ['message' => 'Bonjour'])
        ->assertSessionHasErrors('consent');

    expect(AssistantConversation::count())->toBe(0)->and($fake->requests)->toBe([]);
});

test('le conseiller consulte le profil sans identité ni coordonnées et répond', function () {
    $fake = fakeAssistant([toolUse('tu_1', 'get_my_profile'), answer('Apprenez **Docker**.')]);

    $response = startConversation($this);
    $conversation = AssistantConversation::sole();
    $response->assertRedirect(route('candidate.assistant.show', $conversation));

    expect($conversation->status)->toBe('idle')
        ->and($conversation->consent_at)->not->toBeNull()
        ->and($conversation->transcript)->toHaveCount(2)
        ->and($conversation->transcript[1])->toMatchArray(['role' => 'assistant', 'text' => 'Apprenez **Docker**.', 'tools' => ['get_my_profile']]);

    $result = lastToolResult($fake);
    expect($result['data']['headline'])->toBe('Développeuse Laravel')
        ->and($result['data']['skills'][0]['name'])->toBe('Laravel')
        ->and($result['content'])->not->toContain('amina.benali@example.ma')
        ->and($result['content'])->not->toContain('06 12 34 56 78')
        ->and($result['content'])->not->toContain('0612345678')
        ->and($result['content'])->not->toContain('Orangers')
        ->and($result['content'])->not->toContain('Benali')
        ->and($result['content'])->not->toContain('Amina');

    // Date dans le message, pas dans les consignes ; consignes et outils identiques d'un appel à l'autre
    [$first, $second] = $fake->requests;
    expect($first['messages'][0]['content'][0]['text'])->toContain('Date du jour : '.now()->toDateString())
        ->and($first['system'])->not->toContain(now()->toDateString())
        ->and($second['system'])->toBe($first['system'])
        ->and($second['tools'])->toBe($first['tools'])
        // L'historique ne fait que s'allonger ; le bloc de réflexion est renvoyé tel quel
        ->and(array_slice($second['messages'], 0, 1))->toBe($first['messages'])
        ->and($second['messages'][1]['content'][0])->toBe(['type' => 'thinking', 'thinking' => '', 'signature' => 'sig-tu_1']);

    $this->get(route('candidate.assistant.show', $conversation))
        ->assertOk()->assertSee('<strong>Docker</strong>', false)->assertSee('votre profil');
});

test('une question de suite renvoie l\'historique enregistré à l\'identique', function () {
    $fake = fakeAssistant([answer('Première réponse.'), answer('Deuxième réponse.')]);

    startConversation($this, 'Première question');
    $conversation = AssistantConversation::sole();
    $stored = $conversation->api_messages;
    expect($stored)->toHaveCount(2);

    $this->post(route('candidate.assistant.message', $conversation), ['message' => 'Deuxième question'])
        ->assertRedirect(route('candidate.assistant.show', $conversation));

    $messages = $fake->requests[1]['messages'];
    expect(array_slice($messages, 0, 2))->toBe($stored)
        ->and($messages[2]['content'][0]['text'])->toContain('Deuxième question')
        ->and($conversation->fresh()->transcript)->toHaveCount(4);
});

test('les offres sont proposées avec un rapport de compatibilité explicable', function () {
    $recruiter = Recruiter::factory()->create(['company_id' => Company::factory()->create()->id]);
    $offer = JobOffer::factory()->create([
        'status' => 'published', 'published_at' => now(), 'recruiter_id' => $recruiter->id,
        'company_id' => $recruiter->company_id, 'title' => 'Développeur Laravel', 'city' => 'Rabat',
    ]);
    $offer->skills()->attach(SkillCatalog::resolve('Laravel')->id, ['required' => true]);
    $offer->skills()->attach(SkillCatalog::resolve('Docker')->id, ['required' => true]);

    $fake = fakeAssistant([
        toolUse('tu_1', 'search_job_offers', ['keywords' => 'laravel', 'city' => null, 'limit' => null]),
        toolUse('tu_2', 'get_job_offer', ['offer_id' => $offer->id]),
        answer('Il vous manque Docker.'),
    ]);

    startConversation($this);

    $search = json_decode($fake->requests[1]['messages'][2]['content'][0]['content'], true);
    expect($search['offers'][0])->toMatchArray(['offer_id' => $offer->id, 'title' => 'Développeur Laravel'])
        ->and($search['offers'][0]['compatibility_score'])->toBeInt();

    $detail = lastToolResult($fake)['data'];
    expect($detail['compatibility']['criteria']['skills']['matched_skills'])->toBe(['Laravel'])
        ->and($detail['compatibility']['criteria']['skills']['missing_required_skills'])->toBe(['Docker'])
        ->and($detail['compatibility']['criteria']['skills']['explanation'])->toBe('1 compétence(s) sur 2 demandées.');
});

test('une entrée d\'outil invalide est signalée au modèle sans interrompre le tour', function () {
    $fake = fakeAssistant([toolUse('tu_1', 'get_job_offer', ['offer_id' => 999999]), answer('Offre introuvable.')]);

    startConversation($this);

    expect(lastToolResult($fake))->toMatchArray(['is_error' => true, 'content' => 'Offre introuvable ou non publiée.'])
        ->and(AssistantConversation::sole()->status)->toBe('idle');
});

test('un refus est affiché, le tour est abandonné et peut être relancé', function () {
    $fake = fakeAssistant([
        ['role' => 'assistant', 'content' => [], 'stop_reason' => 'refusal'],
        answer('Voici ma réponse.'),
    ]);

    startConversation($this);
    $conversation = AssistantConversation::sole();
    expect($conversation->status)->toBe('failed')
        ->and($conversation->error)->toContain('ne peut pas répondre')
        ->and($conversation->api_messages)->toBe([]);

    $this->get(route('candidate.assistant.show', $conversation))->assertSee('Relancer');

    $this->post(route('candidate.assistant.retry', $conversation))->assertRedirect();
    $conversation->refresh();
    expect($conversation->status)->toBe('idle')
        ->and($conversation->api_messages)->toHaveCount(2)
        ->and(collect($conversation->transcript)->pluck('role')->all())->toBe(['user', 'assistant'])
        ->and($fake->requests[1]['messages'])->toBe($fake->requests[0]['messages']);
});

test('une erreur d\'API met la conversation en échec avec un message lisible', function () {
    fakeAssistant([fn () => throw new AssistantException("L'assistant ne répond pas. Réessayez plus tard.")]);

    startConversation($this);

    expect(AssistantConversation::sole())->status->toBe('failed')->error->toBe("L'assistant ne répond pas. Réessayez plus tard.");
});

test('trop d\'appels d\'outils arrêtent le tour', function () {
    config(['services.anthropic.assistant.max_tool_rounds' => 2]);
    $fake = fakeAssistant([toolUse('a', 'get_my_profile'), toolUse('b', 'get_my_profile'), toolUse('c', 'get_my_profile')]);

    startConversation($this);

    expect(AssistantConversation::sole()->status)->toBe('failed')
        ->and($fake->requests)->toHaveCount(3)
        ->and(json_encode($fake->requests[2]['messages']))->toContain('Dernier appel');
});

test('une seule question à la fois par conversation', function () {
    fakeAssistant([answer('ok')]);
    startConversation($this);
    $conversation = AssistantConversation::sole();
    $conversation->update(['status' => 'processing']);

    $this->post(route('candidate.assistant.message', $conversation), ['message' => 'Encore ?'])
        ->assertSessionHasErrors('message');

    $this->getJson(route('candidate.assistant.status', $conversation))->assertJson(['status' => 'processing', 'messages' => 2]);
});

test('le Markdown de l\'assistant est rendu sans HTML ni lien dangereux', function () {
    fakeAssistant([answer("<script>alert(1)</script>\n\n[clic](javascript:alert(2)) et [offre](https://example.ma/o)")]);

    startConversation($this);

    $this->get(route('candidate.assistant.show', AssistantConversation::sole()))
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;', false)
        ->assertDontSee('href="javascript:', false)
        ->assertSee('href="https://example.ma/o"', false);
});

test('une conversation n\'est visible que de son auteur et dans son espace', function () {
    fakeAssistant([answer('ok')]);
    startConversation($this);
    $conversation = AssistantConversation::sole();

    $other = User::factory()->create(['role' => 'candidate', 'email_verified_at' => now()]);
    Candidate::factory()->create(['user_id' => $other->id]);
    $this->actingAs($other)->get(route('candidate.assistant.show', $conversation))->assertNotFound();
    $this->actingAs($other)->delete(route('candidate.assistant.destroy', $conversation))->assertNotFound();

    $this->actingAs($this->user)->delete(route('candidate.assistant.destroy', $conversation))
        ->assertRedirect(route('candidate.assistant.index'));
    expect(AssistantConversation::count())->toBe(0);
});

test('les conversations inactives sont purgées après la durée de conservation', function () {
    fakeAssistant([answer('ok'), answer('ok')]);
    startConversation($this);
    startConversation($this);
    AssistantConversation::first()->update(['last_message_at' => now()->subDays(31)]);

    $this->artisan('model:prune', ['--model' => [AssistantConversation::class]])->assertSuccessful();

    expect(AssistantConversation::count())->toBe(1);
});

test('le candidat donne ou retire son accord à l\'analyse par l\'assistant des recruteurs', function () {
    $this->actingAs($this->user)->put(route('candidate.profile.update'), ['ai_assistant_consent' => '1'])->assertRedirect();
    $this->candidate->refresh();
    expect($this->candidate->ai_assistant_consent)->toBeTrue()->and($this->candidate->ai_assistant_consent_at)->not->toBeNull();

    $this->actingAs($this->user)->put(route('candidate.profile.update'), ['ai_assistant_consent' => '0'])->assertRedirect();
    $this->candidate->refresh();
    expect($this->candidate->ai_assistant_consent)->toBeFalse()->and($this->candidate->ai_assistant_consent_at)->toBeNull();
});

describe('assistant recrutement', function () {
    beforeEach(function () {
        $this->recruiterUser = User::factory()->create(['role' => 'recruiter', 'email_verified_at' => now()]);
        $this->recruiter = Recruiter::factory()->create(['user_id' => $this->recruiterUser->id, 'company_id' => Company::factory()->create()->id]);
        $this->offer = JobOffer::factory()->create([
            'status' => 'published', 'published_at' => now(), 'title' => 'Développeur Laravel',
            'recruiter_id' => $this->recruiter->id, 'company_id' => $this->recruiter->company_id,
        ]);
        $this->offer->skills()->attach(SkillCatalog::resolve('Laravel')->id, ['required' => true]);

        // Candidat de beforeEach : sans accord. Un second candidat donne son accord.
        $this->consenting = Candidate::factory()->create([
            'user_id' => User::factory()->create(['role' => 'candidate', 'first_name' => 'Youssef', 'last_name' => 'Alaoui'])->id,
            'headline' => 'Lead Laravel', 'privacy_level' => 'public', 'ai_assistant_consent' => true,
        ]);
        $this->consenting->skills()->attach(SkillCatalog::resolve('Laravel')->id, ['level' => 'expert']);
    });

    function askRecruiter($test, array $responses): FakeAssistantClient
    {
        $fake = fakeAssistant($responses);
        $test->actingAs($test->recruiterUser)
            ->post(route('recruiter.assistant.store'), ['message' => 'Point sur mes candidatures', 'consent' => '1'])
            ->assertRedirect();

        return $fake;
    }

    test('seules les candidatures des candidats consentants sont détaillées, sous référence', function () {
        Application::factory()->create(['candidate_id' => $this->candidate->id, 'job_offer_id' => $this->offer->id, 'status' => 'received']);
        Application::factory()->create(['candidate_id' => $this->consenting->id, 'job_offer_id' => $this->offer->id, 'status' => 'received', 'matching_score' => 88]);

        $fake = askRecruiter($this, [toolUse('tu_1', 'list_applications', ['offer_id' => $this->offer->id, 'status' => null]), answer('ok')]);

        $result = lastToolResult($fake);
        expect($result['data']['applications'])->toHaveCount(1)
            ->and($result['data']['applications'][0])->toMatchArray(['candidate_ref' => 'C-'.$this->consenting->id, 'compatibility_score' => 88])
            ->and($result['data']['not_shared_with_assistant'])->toBe(1)
            ->and($result['content'])->not->toContain('Youssef')
            ->and($result['content'])->not->toContain('Alaoui');
    });

    test('les profils proposés excluent les candidats sans accord ou masqués', function () {
        Candidate::factory()->create([
            'user_id' => User::factory()->create(['role' => 'candidate'])->id,
            'privacy_level' => 'hidden', 'ai_assistant_consent' => true,
        ])->skills()->attach(SkillCatalog::resolve('Laravel')->id);

        $fake = askRecruiter($this, [toolUse('tu_1', 'top_profiles_for_offer', ['offer_id' => $this->offer->id, 'limit' => null]), answer('ok')]);

        $profiles = lastToolResult($fake)['data']['profiles'];
        expect(array_column($profiles, 'candidate_ref'))->toBe(['C-'.$this->consenting->id])
            ->and($profiles[0]['compatibility']['criteria']['skills']['score'])->toBe(100);
    });

    test('le profil d\'un candidat sans accord n\'est pas transmis', function () {
        $fake = askRecruiter($this, [
            toolUse('tu_1', 'get_candidate_profile', ['candidate_ref' => 'C-'.$this->candidate->id, 'offer_id' => null]),
            toolUse('tu_2', 'get_candidate_profile', ['candidate_ref' => 'C-'.$this->consenting->id, 'offer_id' => $this->offer->id]),
            answer('ok'),
        ]);

        $refused = json_decode(json_encode($fake->requests[1]['messages'][2]['content'][0]), true);
        expect($refused['is_error'])->toBeTrue()->and($refused['content'])->toContain('non partagé');

        $shared = lastToolResult($fake)['data'];
        expect($shared['profile']['headline'])->toBe('Lead Laravel')
            ->and($shared['compatibility']['criteria']['skills']['matched_skills'])->toBe(['Laravel'])
            ->and(json_encode($shared))->not->toContain('Youssef');
    });

    test('les offres d\'un autre recruteur sont inaccessibles', function () {
        $other = JobOffer::factory()->create([
            'status' => 'published',
            'recruiter_id' => Recruiter::factory()->create(['company_id' => $this->recruiter->company_id])->id,
            'company_id' => $this->recruiter->company_id,
        ]);

        $fake = askRecruiter($this, [toolUse('tu_1', 'list_applications', ['offer_id' => $other->id, 'status' => null]), answer('ok')]);

        expect(lastToolResult($fake))->toMatchArray(['is_error' => true]);
    });

    test('les espaces candidat et recruteur sont séparés', function () {
        fakeAssistant([answer('ok')]);
        $this->actingAs($this->recruiterUser)
            ->post(route('recruiter.assistant.store'), ['message' => 'Bonjour', 'consent' => '1']);
        $conversation = AssistantConversation::sole();

        expect($conversation->audience)->toBe('recruiter');
        $this->actingAs($this->user)->get(route('recruiter.assistant.index'))->assertForbidden();
        $this->actingAs($this->recruiterUser)->get(route('recruiter.assistant.show', $conversation))->assertOk();
        $this->actingAs($this->recruiterUser)->get(route('candidate.assistant.show', $conversation))->assertForbidden();
    });
});
