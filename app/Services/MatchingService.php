<?php

namespace App\Services;

use App\Models\Candidate;
use App\Models\JobOffer;
use App\Models\MatchingScore;
use App\Support\SkillCatalog;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Score de compatibilité candidat / offre, explicable critère par critère.
 *
 * Le score est une aide à la lecture des profils : il ne trie ni n'écarte
 * aucune candidature automatiquement. Chaque critère renvoie la raison de sa
 * note ; un critère qu'on ne peut pas évaluer (information absente d'un côté
 * ou de l'autre) est signalé comme tel et sort du calcul au lieu de recevoir
 * une note arbitraire. Les poids des critères évalués sont alors ramenés à 100.
 *
 * computeScore() ne lit que les relations déjà chargées ou les charge, et
 * n'écrit rien : seul store() enregistre un score (commande matching:compute).
 */
class MatchingService
{
    /** Version du format de details (les candidatures antérieures ont l'ancien). */
    public const VERSION = 2;

    public const WEIGHTS = [
        'skills' => 40,
        'experience' => 25,
        'location' => 15,
        'availability' => 10,
        'salary' => 10,
    ];

    /** Part d'une compétence déduite (ex. PHP déduit de Laravel) par rapport à une compétence déclarée. */
    public const IMPLIED_CREDIT = 0.5;

    /** Niveaux de confidentialité visibles des recruteurs (cf. CandidatePolicy). */
    public const VISIBLE_PRIVACY_LEVELS = ['public', 'restricted'];

    private const AVAILABILITY_SCORES = [
        'immediate' => 100,
        '1_month' => 85,
        '2_months' => 70,
        '3_months' => 50,
        'not_available' => 10,
    ];

    /**
     * @return array{score: int, details: array{version: int, criteria: array<string, array>}}
     */
    public function computeScore(Candidate $candidate, JobOffer $job): array
    {
        $candidate->loadMissing(['skills', 'experiences']);
        $job->loadMissing('skills');

        $criteria = [
            'skills' => $this->evaluateSkills($candidate, $job),
            'experience' => $this->evaluateExperience($candidate, $job),
            'location' => $this->evaluateLocation($candidate, $job),
            'availability' => $this->evaluateAvailability($candidate),
            'salary' => $this->evaluateSalary($candidate, $job),
        ];

        $weighted = 0;
        $weights = 0;
        foreach ($criteria as $key => &$criterion) {
            $criterion['weight'] = self::WEIGHTS[$key];
            if ($criterion['score'] !== null) {
                $weighted += $criterion['score'] * self::WEIGHTS[$key];
                $weights += self::WEIGHTS[$key];
            }
        }
        unset($criterion);

        return [
            'score' => $weights > 0 ? (int) round($weighted / $weights) : 0,
            'details' => [
                'version' => self::VERSION,
                'criteria' => $criteria,
            ],
        ];
    }

    /** Enregistre le résultat de computeScore() dans matching_scores. */
    public function store(Candidate $candidate, JobOffer $job, array $result): MatchingScore
    {
        $criteria = $result['details']['criteria'];

        return MatchingScore::updateOrCreate(
            ['candidate_id' => $candidate->id, 'job_offer_id' => $job->id],
            [
                'total_score' => $result['score'],
                'skills_score' => $criteria['skills']['score'],
                'experience_score' => $criteria['experience']['score'],
                'location_score' => $criteria['location']['score'],
                'availability_score' => $criteria['availability']['score'],
                'salary_score' => $criteria['salary']['score'],
                'details' => $result['details'],
                'computed_at' => now(),
            ]
        );
    }

    /**
     * Meilleurs profils visibles pour une offre. Seuls les candidats ayant au
     * moins une compétence de l'offre (ou une compétence qui l'implique) sont
     * évalués ; une offre sans compétence est comparée à tous les profils visibles.
     * $scope restreint encore la requête (ex. consentement à l'assistant IA).
     *
     * @return Collection<int, array{candidate: Candidate, result: array}>
     */
    public function getTopCandidatesForJob(JobOffer $job, int $limit = 20, ?\Closure $scope = null): Collection
    {
        $job->loadMissing('skills');

        $query = $this->visibleCandidates()->with(['user', 'skills', 'experiences']);
        if ($scope) {
            $scope($query);
        }

        $keys = $job->skills->pluck('normalized_key')->filter()->values()->all();
        if ($keys) {
            $keys = array_merge($keys, SkillCatalog::implying($keys));
            $query->whereHas('skills', fn (Builder $q) => $q->whereIn('normalized_key', $keys));
        }

        return $this->rank($query, $limit, fn (Candidate $candidate) => [
            'candidate' => $candidate,
            'result' => $this->computeScore($candidate, $job),
        ]);
    }

    /**
     * Offres publiées les plus proches d'un profil. Si le candidat a déclaré
     * des compétences, seules les offres qui en partagent au moins une
     * (directement ou par déduction) sont proposées.
     *
     * @return Collection<int, array{job: JobOffer, result: array}>
     */
    public function getTopJobsForCandidate(Candidate $candidate, int $limit = 20): Collection
    {
        $candidate->loadMissing(['skills', 'experiences']);

        $query = JobOffer::published()->with(['company', 'skills']);

        $keys = $candidate->skills->pluck('normalized_key')->filter()->values()->all();
        if ($keys) {
            $keys = array_merge($keys, array_keys(SkillCatalog::impliedBy($keys)));
            $query->whereHas('skills', fn (Builder $q) => $q->whereIn('normalized_key', $keys));
        }

        return $this->rank($query, $limit, fn (JobOffer $job) => [
            'job' => $job,
            'result' => $this->computeScore($candidate, $job),
        ]);
    }

    /** Candidats que le matching a le droit de proposer à un recruteur. */
    public function visibleCandidates(): Builder
    {
        return Candidate::query()->whereIn('privacy_level', self::VISIBLE_PRIVACY_LEVELS);
    }

    /** Parcourt la requête par paquets en ne gardant que les $limit meilleurs. */
    private function rank(Builder $query, int $limit, callable $evaluate): Collection
    {
        $best = collect();

        $query->chunkById(200, function (Collection $models) use (&$best, $limit, $evaluate) {
            $best = $best->merge($models->map($evaluate))
                ->sortByDesc(fn ($item) => $item['result']['score'])
                ->take($limit)
                ->values();
        });

        return $best;
    }

    // ── Critères ─────────────────────────────────────────────────────────────

    private function evaluateSkills(Candidate $candidate, JobOffer $job): array
    {
        if ($job->skills->isEmpty()) {
            return $this->notEvaluated('matching.skills.no_job_skills');
        }

        $own = [];
        foreach ($candidate->skills as $skill) {
            $own[$skill->normalized_key ?? SkillCatalog::key($skill->name)] = $skill->name;
        }
        $implied = SkillCatalog::impliedBy(array_keys($own));

        $matched = $deduced = $missingRequired = $missingOptional = [];
        $credit = ['required' => [0, 0], 'optional' => [0, 0]]; // [obtenu, total]

        foreach ($job->skills as $skill) {
            $key = $skill->normalized_key ?? SkillCatalog::key($skill->name);
            $group = $skill->pivot->required ? 'required' : 'optional';
            $credit[$group][1]++;

            if (isset($own[$key])) {
                $matched[] = $skill->name;
                $credit[$group][0] += 1;
            } elseif (isset($implied[$key])) {
                $deduced[] = ['skill' => $skill->name, 'via' => $own[$implied[$key]]];
                $credit[$group][0] += self::IMPLIED_CREDIT;
            } elseif ($group === 'required') {
                $missingRequired[] = $skill->name;
            } else {
                $missingOptional[] = $skill->name;
            }
        }

        [$reqGot, $reqTotal] = $credit['required'];
        [$optGot, $optTotal] = $credit['optional'];

        // Compétences obligatoires : 70 % de la note, souhaitées : 30 %,
        // ou 100 % pour la seule catégorie présente dans l'offre.
        $score = match (true) {
            $reqTotal > 0 && $optTotal > 0 => 70 * $reqGot / $reqTotal + 30 * $optGot / $optTotal,
            $reqTotal > 0 => 100 * $reqGot / $reqTotal,
            default => 100 * $optGot / $optTotal,
        };

        return [
            'score' => (int) round($score),
            'reason' => ['key' => 'matching.skills.summary', 'params' => [
                'matched' => count($matched) + count($deduced),
                'total' => $reqTotal + $optTotal,
            ]],
            'matched' => $matched,
            'implied' => $deduced,
            'missing_required' => $missingRequired,
            'missing_optional' => $missingOptional,
        ];
    }

    private function evaluateExperience(Candidate $candidate, JobOffer $job): array
    {
        $years = $this->experienceYears($candidate);
        $min = $job->experience_years_min;
        $max = $job->experience_years_max;

        if ($min === null && $max === null) {
            return $this->notEvaluated('matching.experience.no_requirement', ['years' => $this->formatYears($years)]) + ['years' => $years];
        }

        $min ??= 0;
        $score = $min === 0 || $years >= $min ? 100 : (int) round(100 * $years / $min);

        return [
            'score' => $score,
            'reason' => ['key' => $score === 100 ? 'matching.experience.meets' : 'matching.experience.below', 'params' => [
                'years' => $this->formatYears($years),
                'required' => $max !== null && $max > $min ? "{$min}–{$max}" : (string) $min,
            ]],
            'years' => $years,
        ];
    }

    /**
     * Années d'expérience, périodes qui se chevauchent comptées une seule fois.
     * Une expérience sans date de fin est considérée en cours.
     */
    public function experienceYears(Candidate $candidate): float
    {
        $today = CarbonImmutable::today();
        $periods = [];

        foreach ($candidate->experiences as $experience) {
            if (! $experience->start_date || $experience->start_date->isAfter($today)) {
                continue;
            }
            $end = $experience->current || ! $experience->end_date ? $today : CarbonImmutable::parse($experience->end_date);
            $end = $end->isAfter($today) ? $today : $end;
            $start = CarbonImmutable::parse($experience->start_date);
            if ($end->greaterThan($start)) {
                $periods[] = [$start, $end];
            }
        }

        usort($periods, fn ($a, $b) => $a[0] <=> $b[0]);

        $days = 0;
        $current = null;
        foreach ($periods as [$start, $end]) {
            if ($current && $start->lessThanOrEqualTo($current[1])) {
                $current[1] = $end->greaterThan($current[1]) ? $end : $current[1];

                continue;
            }
            if ($current) {
                $days += $current[0]->diffInDays($current[1]);
            }
            $current = [$start, $end];
        }
        if ($current) {
            $days += $current[0]->diffInDays($current[1]);
        }

        return round($days / 365.25, 1);
    }

    private function evaluateLocation(Candidate $candidate, JobOffer $job): array
    {
        if ($job->remote || $job->remote_type === 'full_remote') {
            return $this->evaluated(100, 'matching.location.remote');
        }

        if (! $job->city) {
            return $this->notEvaluated('matching.location.no_job_city');
        }

        if ($candidate->city && $this->sameText($candidate->city, $job->city)) {
            return $this->evaluated(100, 'matching.location.same_city', ['city' => $job->city]);
        }

        if ($candidate->open_to_relocation) {
            return $this->evaluated(70, 'matching.location.relocation', ['city' => $job->city]);
        }

        if (! $candidate->city && ! $candidate->country) {
            return $this->notEvaluated('matching.location.no_candidate_location');
        }

        if ($candidate->country && $job->country && $this->sameText($candidate->country, $job->country)) {
            return $this->evaluated(50, 'matching.location.same_country', ['city' => $job->city]);
        }

        return $this->evaluated(0, 'matching.location.other_country', ['country' => $job->country]);
    }

    private function evaluateAvailability(Candidate $candidate): array
    {
        $availability = $candidate->availability;

        if (! isset(self::AVAILABILITY_SCORES[$availability])) {
            return $this->notEvaluated('matching.availability.unknown');
        }

        return $this->evaluated(self::AVAILABILITY_SCORES[$availability], "matching.availability.{$availability}");
    }

    private function evaluateSalary(Candidate $candidate, JobOffer $job): array
    {
        if (! $candidate->salary_min && ! $candidate->salary_max) {
            return $this->notEvaluated('matching.salary.no_candidate_salary');
        }
        if (! $job->salary_min && ! $job->salary_max) {
            return $this->notEvaluated('matching.salary.no_job_salary');
        }
        if (($candidate->salary_currency ?? 'MAD') !== ($job->salary_currency ?? 'MAD')
            || ($candidate->salary_period ?? 'monthly') !== ($job->salary_period ?? 'monthly')) {
            return $this->notEvaluated('matching.salary.different_units');
        }

        $candidateMin = (float) ($candidate->salary_min ?: $candidate->salary_max);
        $jobMax = (float) ($job->salary_max ?: $job->salary_min);

        if ($candidateMin <= $jobMax) {
            return $this->evaluated(100, 'matching.salary.within');
        }

        // Prétention au-dessus du maximum de l'offre : -2 points par % d'écart.
        $gap = ($candidateMin - $jobMax) / max(1, $jobMax);
        $score = max(0, (int) round(100 - $gap * 200));

        return $this->evaluated($score, $candidate->salary_negotiable ? 'matching.salary.above_negotiable' : 'matching.salary.above', [
            'gap' => (int) round($gap * 100),
        ]);
    }

    // ── Outils ───────────────────────────────────────────────────────────────

    private function evaluated(int $score, string $key, array $params = []): array
    {
        return ['score' => $score, 'reason' => ['key' => $key, 'params' => $params]];
    }

    private function notEvaluated(string $key, array $params = []): array
    {
        return ['score' => null, 'reason' => ['key' => $key, 'params' => $params]];
    }

    /** 2.5 → « 2,5 », 3.0 → « 3 ». */
    private function formatYears(float $years): string
    {
        return str_replace('.', ',', (string) ($years == (int) $years ? (int) $years : $years));
    }

    private function sameText(string $a, string $b): bool
    {
        return Str::lower(Str::ascii(trim($a))) === Str::lower(Str::ascii(trim($b)));
    }
}
