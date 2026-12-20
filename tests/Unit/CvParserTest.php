<?php

use App\Services\AiCvExtractor;
use App\Services\CVParserService;
use App\Services\CvExtraction;

test('les compétences sont reconnues en mots entiers', function () {
    $skills = collect((new CVParserService())->extractWithKeywords(
        "Développeur JavaScript et C#, .NET, C++.\nJ'utilise Google Drive et Postgres au quotidien."
    )['skills'])->pluck('name')->all();

    expect($skills)->toContain('JavaScript', 'C#', '.NET', 'C++', 'PostgreSQL')
        ->not->toContain('Java')
        ->not->toContain('Go');
});

test('les langues sont reconnues avec ou sans accents, sans niveau inventé', function () {
    $languages = (new CVParserService())->extractWithKeywords("Langues : Francais, ANGLAIS, arabe")['languages'];

    expect(collect($languages)->pluck('name')->all())->toBe(['Arabe', 'Français', 'Anglais'])
        ->and(collect($languages)->pluck('level')->filter()->all())->toBe([]);
});

test('le masquage retire email, téléphones, liens et nom', function () {
    $masked = (new AiCvExtractor())->mask(
        "Karim Idrissi\nkarim@mail.ma | +212 6 12 34 56 78 | 0522-12-34-56\nhttps://github.com/karim www.karim.dev\nKarim Idrissi a dirigé 3 projets en 2023.",
        ['name' => 'Karim Idrissi']
    );

    expect($masked)->not->toContain('karim@mail.ma')
        ->not->toContain('612')
        ->not->toContain('0522')
        ->not->toContain('github.com')
        ->not->toContain('Karim Idrissi')
        ->toContain('en 2023');   // les années ne sont pas prises pour des numéros
});

test('la normalisation écarte les données invalides au lieu de les deviner', function () {
    $result = CvExtraction::normalize([
        'skills' => ['PHP', ['name' => ''], ['name' => str_repeat('x', 300), 'level' => 'expert']],
        'languages' => [['name' => 'Anglais', 'level' => 'C1']],
        'experiences' => [
            ['company_name' => 'Acme', 'position' => 'Dev', 'start_date' => '2022-13', 'current' => 'yes'],
            ['company_name' => 'Acme', 'position' => 'Dev', 'start_date' => '2023-05', 'end_date' => '2021-01'],
        ],
        'contact' => ['email' => 'pas-un-email', 'linkedin' => 'javascript:alert(1)'],
    ]);

    expect($result['skills'])->toHaveCount(1)
        ->and(mb_strlen($result['skills'][0]['name']))->toBe(100)
        ->and($result['languages'][0]['level'])->toBe('c1')
        ->and($result['experiences'][0]['start_date'])->toBeNull()
        ->and($result['experiences'][0]['current'])->toBeFalse()
        ->and($result['experiences'][1]['end_date'])->toBeNull()
        ->and($result['contact']['email'])->toBeNull()
        ->and($result['contact']['linkedin'])->toBeNull();
});

test('le schéma imposé au modèle exige tous les champs et refuse les champs en plus', function () {
    $schema = AiCvExtractor::schema();

    expect($schema['additionalProperties'])->toBeFalse()
        ->and($schema['required'])->toBe(array_keys($schema['properties']))
        ->and($schema['properties']['experiences']['items']['additionalProperties'])->toBeFalse();
});
