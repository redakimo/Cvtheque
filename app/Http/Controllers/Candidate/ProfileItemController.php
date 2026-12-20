<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\Certification;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Language;
use App\Models\Project;
use App\Services\CandidateService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Parcours du candidat : ajout, modification et suppression des éléments de
 * chaque section du profil. La section est donnée par l'URL :
 *
 *   experiences  expériences professionnelles (hors stages)
 *   stages       stages (expériences de type stage)
 *   diplomes     diplômes
 *   formations   formations et certifications
 *   projets      projets
 *   langues      langues
 *
 * Les compétences, liées par une table pivot, ont leur propre contrôleur.
 */
class ProfileItemController extends Controller
{
    /** Section de l'URL => [modèle, relation du candidat, ancre de la page] */
    public const SECTIONS = [
        'experiences' => [Experience::class, 'experiences', 'experiences'],
        'stages' => [Experience::class, 'experiences', 'internships'],
        'diplomes' => [Education::class, 'educations', 'educations'],
        'formations' => [Certification::class, 'certifications', 'trainings'],
        'projets' => [Project::class, 'projects', 'projects'],
        'langues' => [Language::class, 'languages', 'languages'],
    ];

    public function __construct(private readonly CandidateService $candidateService) {}

    public function store(Request $request, string $section): RedirectResponse
    {
        $candidate = $this->candidate();
        $data = $this->validated($request, $section, "{$section}-new", $candidate);

        $candidate->{self::SECTIONS[$section][1]}()->create($data);
        $this->candidateService->refreshProfile($candidate);

        return $this->back($section, __('profile.item_added'));
    }

    public function update(Request $request, string $section, int $id): RedirectResponse
    {
        $candidate = $this->candidate();
        $item = $this->findOwn($candidate, $section, $id);
        $data = $this->validated($request, $section, "{$section}-{$id}", $candidate, $item);

        $item->update($data);
        $this->candidateService->refreshProfile($candidate);

        return $this->back($section, __('profile.item_updated'));
    }

    public function destroy(string $section, int $id): RedirectResponse
    {
        $candidate = $this->candidate();
        $this->findOwn($candidate, $section, $id)->delete();
        $this->candidateService->refreshProfile($candidate);

        return $this->back($section, __('profile.item_deleted'));
    }

    private function candidate(): Candidate
    {
        return auth()->user()->candidate;
    }

    /** Élément du candidat connecté, dans la bonne section ; sinon 404. */
    private function findOwn(Candidate $candidate, string $section, int $id): Model
    {
        $item = $candidate->{self::SECTIONS[$section][1]}()->findOrFail($id);

        if ($item instanceof Experience && $item->isInternship() !== ($section === 'stages')) {
            abort(404);
        }

        return $item;
    }

    private function back(string $section, string $message): RedirectResponse
    {
        return redirect()->to(route('candidate.profile.edit').'#'.self::SECTIONS[$section][2])->with('success', $message);
    }

    /**
     * Valide le formulaire d'une section (erreurs rangées dans un sac propre au
     * formulaire, pour rouvrir le bon) et renvoie les colonnes à enregistrer.
     */
    private function validated(Request $request, string $section, string $form, Candidate $candidate, ?Model $item = null): array
    {
        $month = ['nullable', 'date_format:Y-m'];
        $link = ['nullable', 'url', 'max:255', 'starts_with:http://,https://'];
        $year = (int) date('Y');

        $rules = match ($section) {
            'experiences', 'stages' => [
                'position' => ['required', 'string', 'max:150'],
                'company_name' => ['required', 'string', 'max:150'],
                'sector' => ['nullable', 'string', 'max:100'],
                'location' => ['nullable', 'string', 'max:150'],
                'employment_type' => ['required', Rule::in($section === 'stages' ? Experience::INTERNSHIP_TYPES : Experience::EMPLOYMENT_TYPES)],
                'start' => ['required', 'date_format:Y-m', 'before_or_equal:'.date('Y-m')],
                'end' => [...$month, 'after_or_equal:start', 'required_unless:current,1'],
                'current' => ['boolean'],
                'description' => ['nullable', 'string', 'max:3000'],
                'achievements' => ['nullable', 'string', 'max:3000'],
            ],
            'diplomes' => [
                'degree' => ['required', 'string', 'max:200'],
                'school' => ['required', 'string', 'max:200'],
                'level' => ['nullable', Rule::in(Education::LEVELS)],
                'field_of_study' => ['nullable', 'string', 'max:200'],
                'location' => ['nullable', 'string', 'max:150'],
                'start_year' => ['required', 'integer', 'between:1950,'.($year + 1)],
                'end_year' => ['nullable', 'integer', 'gte:start_year', 'max:'.($year + 8), 'required_unless:current,1'],
                'current' => ['boolean'],
                'grade' => ['nullable', 'string', 'max:100'],
                'description' => ['nullable', 'string', 'max:255'],
            ],
            'formations' => [
                'kind' => ['required', Rule::in(Certification::KINDS)],
                'name' => ['required', 'string', 'max:200'],
                'issuer' => ['nullable', 'string', 'max:200'],
                'issued_at' => $month,
                'expires_at' => [...$month, 'after_or_equal:issued_at'],
                'duration_hours' => ['nullable', 'integer', 'between:1,5000'],
                'credential_id' => ['nullable', 'string', 'max:100'],
                'credential_url' => $link,
                'description' => ['nullable', 'string', 'max:2000'],
            ],
            'projets' => [
                'name' => ['required', 'string', 'max:200'],
                'description' => ['nullable', 'string', 'max:3000'],
                'url' => $link,
                'github_url' => $link,
                'start' => $month,
                'end' => [...$month, 'after_or_equal:start'],
                'current' => ['boolean'],
                'technologies' => ['nullable', 'string', 'max:500'],
            ],
            'langues' => [
                'name' => ['required', 'string', 'max:100', function ($attr, $value, $fail) use ($candidate, $item) {
                    $exists = $candidate->languages()
                        ->whereRaw('lower(name) = ?', [mb_strtolower(trim($value))])
                        ->when($item, fn ($q) => $q->whereKeyNot($item->getKey()))
                        ->exists();
                    if ($exists) {
                        $fail(__('profile.language_exists'));
                    }
                }],
                'level' => ['required', Rule::in(['a1', 'a2', 'b1', 'b2', 'c1', 'c2', 'native'])],
            ],
        };

        $data = $request->validateWithBag($form, $rules, [], $this->attributeNames($section));

        return $this->toColumns($section, $data, $request->boolean('current'));
    }

    /** Champs du formulaire => colonnes de la table. */
    private function toColumns(string $section, array $data, bool $current): array
    {
        $date = fn (?string $month) => $month ? $month.'-01' : null;
        $lines = fn (?string $text) => array_values(array_slice(array_filter(array_map(
            fn ($l) => mb_substr(trim($l), 0, 300),
            preg_split('/\R/', (string) $text)
        )), 0, 20));

        return match ($section) {
            'experiences', 'stages' => [
                'position' => $data['position'],
                'company_name' => $data['company_name'],
                'sector' => $data['sector'] ?? null,
                'location' => $data['location'] ?? null,
                'employment_type' => $data['employment_type'],
                'start_date' => $date($data['start']),
                'end_date' => $current ? null : $date($data['end'] ?? null),
                'current' => $current,
                'description' => $data['description'] ?? null,
                'achievements' => $lines($data['achievements'] ?? null) ?: null,
            ],
            'diplomes' => [
                ...collect($data)->only(['degree', 'school', 'level', 'field_of_study', 'location', 'start_year', 'end_year', 'grade', 'description'])->all(),
                'current' => $current,
            ],
            'formations' => [
                ...collect($data)->only(['kind', 'name', 'issuer', 'duration_hours', 'credential_id', 'credential_url', 'description'])->all(),
                'issued_at' => $date($data['issued_at'] ?? null),
                'expires_at' => $date($data['expires_at'] ?? null),
            ],
            'projets' => [
                ...collect($data)->only(['name', 'description', 'url', 'github_url'])->all(),
                'start_date' => $date($data['start'] ?? null),
                'end_date' => $current ? null : $date($data['end'] ?? null),
                'current' => $current,
                'technologies' => array_values(array_filter(array_map('trim', explode(',', (string) ($data['technologies'] ?? ''))))) ?: null,
            ],
            'langues' => ['name' => trim($data['name']), 'level' => $data['level']],
        };
    }

    private function attributeNames(string $section): array
    {
        // Libellés en minuscule initiale dans les messages : « Le champ établissement est obligatoire. »
        $f = fn (string $key) => mb_strtolower(mb_substr(__("profile.fields.{$key}"), 0, 1)).mb_substr(__("profile.fields.{$key}"), 1);

        return [
            'position' => $section === 'stages' ? $f('internship_subject') : $f('position'),
            'company_name' => $f('company_name'),
            'sector' => $f('sector'),
            'location' => $f('location'),
            'employment_type' => $section === 'stages' ? $f('internship_type') : $f('employment_type'),
            'start' => $f('start'),
            'end' => $f('end'),
            'description' => $f('description'),
            'achievements' => $f('achievements'),
            'degree' => $f('degree'),
            'school' => $f('school'),
            'level' => $section === 'langues' ? $f('language_level') : $f('level'),
            'field_of_study' => $f('field_of_study'),
            'start_year' => $f('start_year'),
            'end_year' => $f('end_year'),
            'grade' => $f('grade'),
            'kind' => $f('kind'),
            'name' => match ($section) { 'langues' => $f('language'), 'projets' => $f('project_name'), default => $f('name_training') },
            'issuer' => $f('issuer'),
            'issued_at' => $f('issued_at'),
            'expires_at' => $f('expires_at'),
            'duration_hours' => $f('duration_hours'),
            'credential_id' => $f('credential_id'),
            'credential_url' => $f('credential_url'),
            'url' => $f('url'),
            'github_url' => $f('github_url'),
            'technologies' => $f('technologies'),
        ];
    }
}
