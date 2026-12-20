<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\Experience;
use App\Models\JobOffer;
use App\Models\Skill;
use App\Services\MatchingService;
use App\Support\MatchingReport;
use App\Support\SkillCatalog;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * API de la skill « Saw Recruitment » (Agensi) : /api/v1/skill/*.
 *
 * Jeton personnel Sanctum avec la capacité skill:use. Seules des données
 * publiques sortent (offres publiées) ; le profil envoyé pour un calcul de
 * compatibilité ne contient que des données professionnelles (compétences,
 * années d'expérience, ville, disponibilité, salaire), n'est pas enregistré
 * et ne crée aucune compétence en base.
 */
class SkillApiController extends Controller
{
    public const VERSION = '1.0';

    private const AVAILABILITIES = ['immediate', '1_month', '2_months', '3_months', 'not_available'];

    public function __construct(private readonly MatchingService $matching)
    {
    }

    /** Offres publiées : mots-clés, ville, télétravail. */
    public function jobs(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'remote' => ['nullable', 'boolean'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $like = fn (string $v) => '%'.Str::lower(str_replace(['%', '_', '\\'], '', $v)).'%';
        $query = JobOffer::published()->with(['company', 'skills'])->latest('published_at');

        foreach (preg_split('/\s+/', trim($data['q'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $query->where(fn ($q) => $q->whereRaw('lower(title) like ?', [$like($word)])
                ->orWhereRaw('lower(description) like ?', [$like($word)]));
        }
        if (filled($data['city'] ?? null)) {
            $query->whereRaw('lower(city) like ?', [$like($data['city'])]);
        }
        if ($request->boolean('remote')) {
            $query->where(fn ($q) => $q->where('remote', true)->orWhere('remote_type', 'full_remote'));
        }

        $jobs = $query->limit($data['limit'] ?? 10)->get();

        return response()->json([
            'version' => self::VERSION,
            'jobs' => $jobs->map(fn (JobOffer $job) => $this->offer($job))->all(),
        ]);
    }

    public function job(int $id): JsonResponse
    {
        $job = JobOffer::published()->with(['company', 'skills'])->findOrFail($id);

        return response()->json(['version' => self::VERSION, 'job' => $this->offer($job, true)]);
    }

    /**
     * Compatibilité d'un profil avec une offre publiée (job_id) ou décrite
     * (job), avec la méthode de la plateforme. Rien n'est enregistré.
     */
    public function match(Request $request): JsonResponse
    {
        $data = $request->validate([
            'profile' => ['required', 'array'],
            'profile.skills' => ['required', 'array', 'max:100'],
            'profile.skills.*' => ['required', 'string', 'max:60'],
            'profile.experience_years' => ['nullable', 'numeric', 'min:0', 'max:60'],
            'profile.city' => ['nullable', 'string', 'max:100'],
            'profile.country' => ['nullable', 'string', 'max:100'],
            'profile.open_to_relocation' => ['nullable', 'boolean'],
            'profile.availability' => ['nullable', 'in:'.implode(',', self::AVAILABILITIES)],
            'profile.salary' => ['nullable', 'array'],
            'profile.salary.min' => ['nullable', 'numeric', 'min:0'],
            'profile.salary.max' => ['nullable', 'numeric', 'min:0'],
            'profile.salary.currency' => ['nullable', 'string', 'size:3'],
            'profile.salary.period' => ['nullable', 'in:hourly,daily,monthly,yearly'],
            'profile.salary.negotiable' => ['nullable', 'boolean'],

            'job_id' => ['required_without:job', 'nullable', 'integer'],
            'job' => ['required_without:job_id', 'nullable', 'array'],
            'job.title' => ['nullable', 'string', 'max:200'],
            'job.required_skills' => ['nullable', 'array', 'max:50'],
            'job.required_skills.*' => ['string', 'max:60'],
            'job.optional_skills' => ['nullable', 'array', 'max:50'],
            'job.optional_skills.*' => ['string', 'max:60'],
            'job.experience_years_min' => ['nullable', 'integer', 'min:0', 'max:40'],
            'job.experience_years_max' => ['nullable', 'integer', 'min:0', 'max:40'],
            'job.city' => ['nullable', 'string', 'max:100'],
            'job.country' => ['nullable', 'string', 'max:100'],
            'job.remote' => ['nullable', 'boolean'],
            'job.salary' => ['nullable', 'array'],
            'job.salary.min' => ['nullable', 'numeric', 'min:0'],
            'job.salary.max' => ['nullable', 'numeric', 'min:0'],
            'job.salary.currency' => ['nullable', 'string', 'size:3'],
            'job.salary.period' => ['nullable', 'in:hourly,daily,monthly,yearly'],
        ]);

        $job = isset($data['job_id'])
            ? JobOffer::published()->with('skills')->findOrFail($data['job_id'])
            : $this->transientJob($data['job']);

        $report = MatchingReport::readable($this->matching->computeScore($this->transientCandidate($data['profile']), $job));

        return response()->json([
            'version' => self::VERSION,
            'method' => 'saw-matching-v'.MatchingService::VERSION,
            'job' => isset($data['job_id']) ? ['id' => $job->id, 'title' => $job->title, 'url' => route('jobs.show', $job->slug)] : null,
            'report' => $report,
            'notice' => __('matching.disclaimer'),
        ]);
    }

    /** Noms de compétences ramenés au catalogue, avec les compétences déduites. */
    public function normalizeSkills(Request $request): JsonResponse
    {
        $data = $request->validate([
            'skills' => ['required_without:text', 'nullable', 'array', 'max:100'],
            'skills.*' => ['string', 'max:60'],
            'text' => ['required_without:skills', 'nullable', 'string', 'max:20000'],
        ]);

        $taxonomy = SkillCatalog::taxonomy();
        $names = [];
        foreach ($data['skills'] ?? [] as $name) {
            $names[SkillCatalog::key(SkillCatalog::canonicalName($name))] = SkillCatalog::canonicalName($name);
        }
        // Texte libre : compétences connues repérées (catalogue et alias)
        foreach (isset($data['text']) ? SkillCatalog::findIn($data['text']) : [] as $key) {
            $names[$key] ??= $taxonomy['aliases'][$key] ?? Skill::where('normalized_key', $key)->value('name') ?? $key;
        }

        $implied = [];
        foreach (SkillCatalog::impliedBy(array_keys($names)) as $key => $origin) {
            $implied[] = ['skill' => $taxonomy['aliases'][$key] ?? $key, 'via' => $names[$origin]];
        }

        return response()->json([
            'version' => self::VERSION,
            'skills' => array_values($names),
            'implied' => $implied,
        ]);
    }

    private function offer(JobOffer $job, bool $details = false): array
    {
        $plain = fn (?string $v) => trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', (string) $v)), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');

        return array_filter([
            'id' => $job->id,
            'title' => $job->title,
            'company' => $job->company?->name,
            'city' => $job->city,
            'country' => $job->country,
            'remote' => (bool) $job->remote || $job->remote_type === 'full_remote',
            'contract_type' => $job->contract_type,
            'experience_years_min' => $job->experience_years_min,
            'experience_years_max' => $job->experience_years_max,
            'salary' => $job->salary_visible && ($job->salary_min || $job->salary_max) ? [
                'min' => $job->salary_min !== null ? (float) $job->salary_min : null,
                'max' => $job->salary_max !== null ? (float) $job->salary_max : null,
                'currency' => $job->salary_currency,
                'period' => $job->salary_period,
            ] : null,
            'required_skills' => $job->skills->filter(fn ($s) => $s->pivot->required)->pluck('name')->values()->all(),
            'optional_skills' => $job->skills->reject(fn ($s) => $s->pivot->required)->pluck('name')->values()->all(),
            'published_at' => $job->published_at?->toDateString(),
            'description' => $details ? Str::limit($plain($job->description), 4000) : null,
            'requirements' => $details ? Str::limit($plain($job->requirements), 2000) : null,
            'url' => route('jobs.show', $job->slug),
        ], fn ($v) => $v !== null && $v !== '');
    }

    /** Profil non enregistré, au format attendu par MatchingService. */
    private function transientCandidate(array $profile): Candidate
    {
        $salary = $profile['salary'] ?? [];
        $candidate = new Candidate([
            'city' => $profile['city'] ?? null,
            'country' => $profile['country'] ?? null,
            'open_to_relocation' => (bool) ($profile['open_to_relocation'] ?? false),
            'availability' => $profile['availability'] ?? null,
            'salary_min' => $salary['min'] ?? null,
            'salary_max' => $salary['max'] ?? null,
            'salary_currency' => strtoupper($salary['currency'] ?? 'MAD'),
            'salary_period' => $salary['period'] ?? 'monthly',
            'salary_negotiable' => (bool) ($salary['negotiable'] ?? false),
        ]);
        $candidate->setRelation('skills', $this->skills($profile['skills']));

        // Années d'expérience déclarées : une période continue jusqu'à aujourd'hui
        $years = (float) ($profile['experience_years'] ?? 0);
        $candidate->setRelation('experiences', new Collection($years > 0 ? [new Experience([
            'start_date' => CarbonImmutable::today()->subDays((int) round($years * 365.25)),
            'current' => true,
        ])] : []));

        return $candidate;
    }

    private function transientJob(array $data): JobOffer
    {
        $salary = $data['salary'] ?? [];
        $job = new JobOffer([
            'title' => $data['title'] ?? null,
            'city' => $data['city'] ?? null,
            'country' => $data['country'] ?? null,
            'remote' => (bool) ($data['remote'] ?? false),
            'experience_years_min' => $data['experience_years_min'] ?? null,
            'experience_years_max' => $data['experience_years_max'] ?? null,
            'salary_min' => $salary['min'] ?? null,
            'salary_max' => $salary['max'] ?? null,
            'salary_currency' => strtoupper($salary['currency'] ?? 'MAD'),
            'salary_period' => $salary['period'] ?? 'monthly',
        ]);
        $job->setRelation('skills', $this->skills($data['required_skills'] ?? [], true)
            ->merge($this->skills($data['optional_skills'] ?? [], false)));

        return $job;
    }

    /**
     * Compétences en mémoire (aucune ligne créée), sans doublon.
     *
     * @return Collection<int, Skill>
     */
    private function skills(array $names, ?bool $required = null): Collection
    {
        $skills = [];
        foreach ($names as $name) {
            $canonical = SkillCatalog::canonicalName($name);
            $key = SkillCatalog::key($canonical);
            if ($key === '' || isset($skills[$key])) {
                continue;
            }
            $skill = new Skill(['name' => $canonical]);
            $skill->normalized_key = $key;
            if ($required !== null) {
                $skill->setRelation('pivot', new Pivot(['required' => $required]));
            }
            $skills[$key] = $skill;
        }

        return new Collection(array_values($skills));
    }
}
