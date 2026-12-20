<?php

namespace App\Services\ExternalJobs;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Jooble (https://jooble.org) : moteur d'offres, recherche par mots-clés et lieu.
 *
 * L'offre gratuite autorise 100 requêtes par jour et par clé (remise à zéro à
 * minuit UTC). Le compteur local daily_limit garde une marge.
 */
class JoobleSource implements JobSource
{
    public function key(): string
    {
        return 'jooble';
    }

    public function mode(): string
    {
        return self::SEARCH;
    }

    public function isEnabled(): bool
    {
        return filled(config('external_jobs.sources.jooble.api_key'));
    }

    /** Requêtes restantes aujourd'hui (jour UTC). */
    public function remainingRequests(): int
    {
        return max(0, config('external_jobs.sources.jooble.daily_limit', 90) - (int) Cache::get($this->counterKey(), 0));
    }

    public function fetch(?string $keywords = null, ?string $location = null): array
    {
        $config = config('external_jobs.sources.jooble');

        if ($this->remainingRequests() <= 0) {
            throw new ExternalJobsException('Quota journalier Jooble atteint.');
        }

        // Compté avant l'appel : une requête échouée consomme aussi le quota
        Cache::add($this->counterKey(), 0, now('UTC')->endOfDay());
        Cache::increment($this->counterKey());

        try {
            $response = Http::timeout(config('external_jobs.timeout', 15))
                ->acceptJson()
                ->post(rtrim($config['url'], '/').'/'.$config['api_key'], [
                    'keywords' => (string) $keywords,
                    'location' => $location ?: $config['default_location'],
                    'page' => 1,
                    'ResultOnPage' => 30,
                ]);
        } catch (ConnectionException $e) {
            throw new ExternalJobsException('Jooble injoignable : '.$e->getMessage(), previous: $e);
        }

        if (! $response->successful() || ! is_array($response->json('jobs'))) {
            // Ne jamais journaliser l'URL : elle contient la clé
            throw new ExternalJobsException("Jooble a répondu {$response->status()}.");
        }

        $jobs = [];
        foreach ($response->json('jobs') as $job) {
            if (empty($job['id']) || empty($job['title']) || empty($job['link'])) {
                continue;
            }

            $jobs[] = new ExternalJobData(
                externalId: (string) $job['id'],
                title: (string) $job['title'],
                url: (string) $job['link'],
                company: $job['company'] ?? null,
                location: $job['location'] ?? null,
                remote: (bool) preg_match('/t[ée]l[ée]travail|remote/iu', ($job['location'] ?? '').' '.($job['title'] ?? '')),
                contractType: $job['type'] ?? null,
                salary: $job['salary'] ?? null,
                text: $job['snippet'] ?? null,
                publishedAt: $this->date($job['updated'] ?? null),
            );
        }

        return $jobs;
    }

    private function counterKey(): string
    {
        return 'external_jobs:jooble:requests:'.now('UTC')->toDateString();
    }

    private function date(?string $value): ?CarbonImmutable
    {
        try {
            return $value ? CarbonImmutable::parse($value) : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
