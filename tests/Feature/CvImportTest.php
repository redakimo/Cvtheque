<?php

use App\Models\Candidate;
use App\Models\CvImport;
use App\Models\User;
use App\Services\AiCvExtractor;
use App\Services\AiExtractionException;
use App\Services\ElasticsearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

const CV_TEXT = [
    'Sara Alaoui',
    'sara.alaoui@example.com - 0612345678 - linkedin.com/in/sara-alaoui',
    'Développeuse Full Stack',
    'Compétences : PHP, Laravel, JavaScript, PostgreSQL, Docker',
    'Expérience : Développeuse web chez Atlas Digital, Casablanca, 2021-2024',
    '2016 - 2019 École Nationale des Sciences Appliquées de Fès',
    'Langues : Français courant, Anglais',
];

/** Génère un vrai fichier DOCX contenant les lignes données. */
function makeDocx(array $lines): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'docx');
    $zip = new ZipArchive();
    $zip->open($path, ZipArchive::OVERWRITE);
    $paragraphs = implode('', array_map(
        fn ($l) => '<w:p><w:r><w:t>'.htmlspecialchars($l, ENT_XML1).'</w:t></w:r></w:p>',
        $lines
    ));
    $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
    $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'.$paragraphs.'</w:body></w:document>');
    $zip->close();

    return new UploadedFile($path, 'cv-sara.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', null, true);
}

/** Extracteur IA dont seul l'appel réseau est remplacé. */
class FakeAiCvExtractor extends AiCvExtractor
{
    public array $sentTexts = [];

    public function __construct(private ?string $json = null, private bool $fail = false)
    {
        parent::__construct(['enabled' => true, 'api_key' => 'test-key']);
    }

    protected function requestExtraction(string $maskedText): string
    {
        $this->sentTexts[] = $maskedText;
        if ($this->fail) {
            throw new AiExtractionException('API indisponible');
        }

        return $this->json;
    }
}

function aiResponse(): string
{
    return json_encode([
        'headline' => 'Développeuse Full Stack',
        'summary' => null,
        'skills' => [
            ['name' => 'PHP', 'level' => null, 'evidence' => 'Compétences : PHP'],
            ['name' => 'Laravel', 'level' => 'advanced', 'evidence' => 'Laravel'],
            ['name' => 'laravel', 'level' => null, 'evidence' => null],          // doublon, écarté
            ['name' => 'PostgreSQL', 'level' => 'guru', 'evidence' => null],    // niveau hors liste, mis à null
        ],
        'languages' => [
            ['name' => 'Français', 'level' => 'c1'],
            ['name' => 'Anglais', 'level' => null],
        ],
        'educations' => [
            ['school' => 'ENSA Fès', 'degree' => "Diplôme d'ingénieur", 'field_of_study' => 'Informatique', 'start_year' => 2016, 'end_year' => 2019],
            ['school' => 'Lycée', 'degree' => null, 'field_of_study' => null, 'start_year' => 2020, 'end_year' => 2010], // dates incohérentes, écartée
        ],
        'experiences' => [
            ['company_name' => 'Atlas Digital', 'position' => 'Développeuse web', 'location' => 'Casablanca', 'start_date' => '2021-01', 'end_date' => '2024-12', 'current' => false, 'description' => 'Développement Laravel.'],
            ['company_name' => 'Freelance', 'position' => 'Consultante', 'location' => null, 'start_date' => null, 'end_date' => null, 'current' => true, 'description' => null],
        ],
    ]);
}

beforeEach(function () {
    Storage::fake('minio');
    $this->mock(ElasticsearchService::class)->shouldIgnoreMissing();

    $this->user = User::factory()->create(['role' => 'candidate', 'email_verified_at' => now()]);
    $this->candidate = Candidate::factory()->create(['user_id' => $this->user->id]);
});

function importCv(array $data = []): CvImport
{
    test()->actingAs(test()->user)
        ->post(route('candidate.cv.import.store'), ['cv_file' => makeDocx(CV_TEXT)] + $data)
        ->assertRedirect();

    return CvImport::latest()->firstOrFail();
}

test('sans IA, le CV est analysé par mots-clés et le fichier source est supprimé', function () {
    $import = importCv();

    expect($import->status)->toBe('done')
        ->and($import->parser)->toBe('keywords')
        ->and($import->file_path)->toBeNull()
        ->and(collect($import->result['skills'])->pluck('name')->all())
            ->toContain('PHP', 'Laravel', 'JavaScript', 'PostgreSQL', 'Docker')
            ->not->toContain('Java')
        ->and(collect($import->result['languages'])->pluck('name')->all())->toContain('Français', 'Anglais')
        ->and($import->result['contact']['email'])->toBe('sara.alaoui@example.com');

    Storage::disk('minio')->assertDirectoryEmpty("cv-imports/{$this->candidate->id}");

    $this->get(route('candidate.cv.import.review', $import))->assertOk()->assertSee('Analyse simple');
});

test('avec consentement, le CV est structuré par IA sans coordonnées dans le texte envoyé', function () {
    $fake = new FakeAiCvExtractor(aiResponse());
    $this->app->instance(AiCvExtractor::class, $fake);

    $import = importCv(['ai_consent' => '1']);

    expect($import->parser)->toBe('ai')
        ->and($import->result['experiences'])->toHaveCount(2)
        ->and(collect($import->result['skills'])->pluck('name')->all())->toBe(['PHP', 'Laravel', 'PostgreSQL'])
        ->and($import->result['skills'][2]['level'])->toBeNull()
        ->and($import->result['educations'])->toHaveCount(1)
        ->and($import->result['experiences'][0]['start_date'])->toBe('2021-01-01')
        // Les coordonnées viennent de l'extraction locale
        ->and($import->result['contact']['email'])->toBe('sara.alaoui@example.com');

    $sent = $fake->sentTexts[0];
    expect($sent)->not->toContain('sara.alaoui@example.com')
        ->not->toContain('0612345678')
        ->not->toContain('linkedin.com/in/sara-alaoui')
        ->not->toContain('Sara Alaoui')
        ->toContain('[EMAIL]', '[TELEPHONE]', '[LIEN]', '[NOM]');

    $this->get(route('candidate.cv.import.review', $import))->assertOk()
        ->assertSee('Analyse par IA')->assertSee('Atlas Digital');
});

test("sans consentement, l'IA n'est jamais appelée", function () {
    $fake = new FakeAiCvExtractor(aiResponse());
    $this->app->instance(AiCvExtractor::class, $fake);

    $import = importCv();

    expect($import->parser)->toBe('keywords')->and($fake->sentTexts)->toBeEmpty();
});

test("si l'IA échoue, l'analyse par mots-clés prend le relais avec un avertissement", function () {
    $this->app->instance(AiCvExtractor::class, new FakeAiCvExtractor(fail: true));

    $import = importCv(['ai_consent' => '1']);

    expect($import->status)->toBe('done')
        ->and($import->parser)->toBe('keywords')
        ->and($import->notice)->toBe(__('cv.ai_fallback'));
});

test("un fichier sans texte lisible fait échouer l'import proprement", function () {
    $this->actingAs($this->user)
        ->post(route('candidate.cv.import.store'), ['cv_file' => makeDocx(['Trop court'])])
        ->assertRedirect();

    $import = CvImport::latest()->firstOrFail();
    expect($import->status)->toBe('failed')->and($import->file_path)->toBeNull();
    $this->get(route('candidate.cv.import.review', $import))->assertOk()->assertSee(__('cv.unreadable'));
});

test('la confirmation ajoute la sélection au profil sans effacer l\'existant, puis supprime l\'import', function () {
    $this->app->instance(AiCvExtractor::class, new FakeAiCvExtractor(aiResponse()));
    $this->candidate->skills()->create(['name' => 'Git'], ['level' => 'expert']);
    $import = importCv(['ai_consent' => '1']);

    $this->post(route('candidate.cv.import.confirm', $import), [
        'skills' => [0, 1],                                   // PHP, Laravel (pas PostgreSQL)
        'educations' => [0],
        'languages' => [
            0 => ['selected' => '1', 'level' => 'c1'],
            1 => ['selected' => '1', 'level' => 'b2'],        // niveau précisé par le candidat
        ],
        'experiences' => [
            0 => ['selected' => '1', 'start_date' => '2021-01', 'end_date' => '2024-12'],
            1 => ['selected' => '1', 'start_date' => '2025-02', 'current' => '1'],   // date ajoutée par le candidat
        ],
        'apply_headline' => '1',
    ])->assertRedirect(route('candidate.profile.edit'));

    $candidate = $this->candidate->fresh();
    expect($candidate->skills->pluck('name')->sort()->values()->all())->toBe(['Git', 'Laravel', 'PHP'])
        ->and($candidate->skills->firstWhere('name', 'Laravel')->pivot->level)->toBe('advanced')
        ->and($candidate->languages->pluck('level', 'name')->all())->toBe(['Français' => 'c1', 'Anglais' => 'b2'])
        ->and($candidate->educations)->toHaveCount(1)
        ->and($candidate->experiences)->toHaveCount(2)
        ->and($candidate->experiences->firstWhere('company_name', 'Freelance')->current)->toBeTrue()
        ->and($candidate->headline)->toBe('Développeuse Full Stack')
        ->and(CvImport::find($import->id))->toBeNull();
});

test('une langue sans niveau ou une expérience sans date de début est refusée', function () {
    $this->app->instance(AiCvExtractor::class, new FakeAiCvExtractor(aiResponse()));
    $import = importCv(['ai_consent' => '1']);

    $this->from(route('candidate.cv.import.review', $import))
        ->post(route('candidate.cv.import.confirm', $import), [
            'languages' => [1 => ['selected' => '1', 'level' => '']],
            'experiences' => [1 => ['selected' => '1', 'start_date' => '']],
        ])
        ->assertRedirect(route('candidate.cv.import.review', $import))
        ->assertSessionHasErrors(['languages.1.level', 'experiences.1.start_date']);

    expect($this->candidate->fresh()->languages)->toHaveCount(0)
        ->and(CvImport::find($import->id))->not->toBeNull();
});

test("un candidat ne peut ni voir ni confirmer l'import d'un autre", function () {
    $import = importCv();

    $other = User::factory()->create(['role' => 'candidate', 'email_verified_at' => now()]);
    Candidate::factory()->create(['user_id' => $other->id]);

    $this->actingAs($other)->get(route('candidate.cv.import.review', $import))->assertNotFound();
    $this->actingAs($other)->post(route('candidate.cv.import.confirm', $import), ['skills' => [0]])->assertNotFound();
});

test('les anciens fichiers .doc sont refusés', function () {
    $doc = UploadedFile::fake()->create('cv.doc', 20, 'application/msword');

    $this->actingAs($this->user)
        ->post(route('candidate.cv.import.store'), ['cv_file' => $doc])
        ->assertSessionHasErrors('cv_file');
});

test('les imports de plus de 24 h sont purgés avec leur fichier', function () {
    Storage::disk('minio')->put('cv-imports/x/old.pdf', 'pdf');
    $old = $this->candidate->cvImports()->create([
        'status' => 'pending', 'original_filename' => 'old.pdf',
        'mime_type' => 'application/pdf', 'file_path' => 'cv-imports/x/old.pdf',
    ]);
    $old->forceFill(['created_at' => now()->subHours(25)])->save();
    $recent = importCv();

    $this->artisan('model:prune', ['--model' => [CvImport::class]])->assertSuccessful();

    expect(CvImport::find($old->id))->toBeNull()->and(CvImport::find($recent->id))->not->toBeNull();
    Storage::disk('minio')->assertMissing('cv-imports/x/old.pdf');
});
