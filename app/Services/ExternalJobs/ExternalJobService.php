<?php

namespace App\Services\ExternalJobs;

use App\Models\Candidate;
use App\Models\ExternalJob;
use App\Models\Skill;
use App\Support\SkillCatalog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Offres externes : import des flux, recherche à la demande et comparaison
 * avec le profil du candidat.
 */
class ExternalJobService
{
    private const EXCERPT_LENGTH = 400;

    /** @param  list<JobSource>  $sources */
    public function __construct(private readonly array $sources) {}

    /** @return list<JobSource> */
    public function enabledSources(?string $mode = null): array
    {
        return array_values(array_filter(
            $this->sources,
            fn (JobSource $s) => $s->isEnabled() && ($mode === null || $s->mode() === $mode)
        ));
    }

    public function source(string $key): ?JobSource
    {
        foreach ($this->sources as $source) {
            if ($source->key() === $key) {
                return $source;
            }
        }

        return null;
    }

    /**
     * Récupère les offres d'une source et les enregistre (ou met à jour).
     *
     * @return int nombre d'offres enregistrées
     *
     * @throws ExternalJobsException
     */
    public function import(JobSource $source, ?string $keywords = null, ?string $location = null): int
    {
        SkillCatalog::flush();
        $now = now();
        $count = 0;

        foreach ($source->fetch($keywords, $location) as $job) {
            $url = $this->safeUrl($job->url);
            if ($url === null) {
                continue;
            }

            ExternalJob::updateOrCreate(
                ['source' => $source->key(), 'external_id' => $job->externalId],
                [
                    'title' => Str::limit(trim(strip_tags($job->title)), 250, ''),
                    'company' => $this->clean($job->company, 250),
                    'location' => $this->clean($job->location, 250),
                    'remote' => $job->remote,
                    'contract_type' => $this->clean($job->contractType, 50),
                    'salary' => $this->clean($job->salary, 100),
                    'excerpt' => $job->text ? Str::limit($this->plainText($job->text), self::EXCERPT_LENGTH) : null,
                    'url' => $url,
                    'skill_keys' => SkillCatalog::findIn($job->title.' '.$job->text),
                    'published_at' => $job->publishedAt,
                    'fetched_at' => $now,
                ]
            );
            $count++;
        }

        return $count;
    }

    /**
     * Interroge les sources « recherche » (une fois par requête et par période
     * de cache), puis cherche dans toutes les offres externes enregistrées.
     *
     * @return array{jobs: LengthAwarePaginator, errors: list<string>}
     */
    public function search(?string $keywords, ?string $location, int $perPage = 20): array
    {
        $keywords = $this->clean($keywords, 100);
        $location = $this->clean($location, 100);
        $errors = [];

        if ($keywords) {
            foreach ($this->enabledSources(JobSource::SEARCH) as $source) {
                $cacheKey = 'external_jobs:search:'.$source->key().':'.md5(Str::lower($keywords.'|'.$location));
                if (Cache::has($cacheKey)) {
                    continue;
                }
                try {
                    $this->import($source, $keywords, $location);
                    Cache::put($cacheKey, true, now()->addMinutes(config("external_jobs.sources.{$source->key()}.cache_minutes", 360)));
                } catch (ExternalJobsException $e) {
                    Log::warning("Offres externes ({$source->key()}) : {$e->getMessage()}");
                    $errors[] = $source->key();
                }
            }
        }

        $query = ExternalJob::query()->whereIn('source', array_map(fn ($s) => $s->key(), $this->enabledSources()));

        // Comparaison en minuscules : même résultat sous PostgreSQL et SQLite
        $like = fn (string $value) => '%'.Str::lower(str_replace(['%', '_', '\\'], '', $value)).'%';

        foreach ($keywords ? preg_split('/\s+/', $keywords) : [] as $word) {
            $query->where(fn ($q) => $q->whereRaw('lower(title) like ?', [$like($word)])
                ->orWhereRaw('lower(excerpt) like ?', [$like($word)])
                ->orWhereRaw('lower(company) like ?', [$like($word)]));
        }
        if ($location) {
            $query->where(fn ($q) => $q->whereRaw('lower(location) like ?', [$like($location)])->orWhere('remote', true));
        }

        return [
            'jobs' => $query->orderByDesc('published_at')->orderByDesc('id')->paginate($perPage)->withQueryString(),
            'errors' => $errors,
        ];
    }

    /**
     * Compétences de l'annonce comparées au profil : déclarées, déduites
     * (ex. PHP pour un profil Laravel), absentes du profil.
     *
     * @return array{matched: list<string>, implied: list<array{skill: string, via: string}>, missing: list<string>}
     */
    public function compareSkills(ExternalJob $job, Candidate $candidate, array $names = []): array
    {
        $own = [];
        foreach ($candidate->skills as $skill) {
            $own[$skill->normalized_key ?? SkillCatalog::key($skill->name)] = $skill->name;
        }
        $implied = SkillCatalog::impliedBy(array_keys($own));

        $result = ['matched' => [], 'implied' => [], 'missing' => []];
        foreach ($job->skill_keys ?? [] as $key) {
            $name = $names[$key] ?? $key;
            if (isset($own[$key])) {
                $result['matched'][] = $own[$key];
            } elseif (isset($implied[$key])) {
                $result['implied'][] = ['skill' => $name, 'via' => $own[$implied[$key]]];
            } else {
                $result['missing'][] = $name;
            }
        }

        return $result;
    }

    /**
     * Noms affichés des compétences repérées dans un lot d'offres (une requête).
     *
     * @param  iterable<ExternalJob>  $jobs
     * @return array<string, string> clé => nom
     */
    public function skillNames(iterable $jobs): array
    {
        $keys = [];
        foreach ($jobs as $job) {
            array_push($keys, ...($job->skill_keys ?? []));
        }

        return $keys ? Skill::whereIn('normalized_key', array_unique($keys))->pluck('name', 'normalized_key')->all() : [];
    }

    private function plainText(string $text): string
    {
        $text = html_entity_decode(strip_tags(str_replace('<', ' <', $text)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }

    private function clean(?string $value, int $max): ?string
    {
        $value = $value === null ? '' : $this->plainText($value);

        return $value === '' ? null : Str::limit($value, $max, '');
    }

    /** Les liens affichés ne peuvent être que http(s) ; sinon l'offre est ignorée. */
    private function safeUrl(string $url): ?string
    {
        return preg_match('#^https?://#i', $url) && filter_var($url, FILTER_VALIDATE_URL) && strlen($url) <= 1000
            ? $url
            : null;
    }
}
