<?php

namespace App\Services\ExternalJobs;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Remotive (https://remotive.com) : offres en télétravail.
 *
 * Importé en flux, 4 fois par jour au plus, conformément aux conditions de
 * l'API. Les annonces sont affichées avec un lien vers Remotive et la mention
 * de la source.
 */
class RemotiveSource implements JobSource
{
    public function key(): string
    {
        return 'remotive';
    }

    public function mode(): string
    {
        return self::FEED;
    }

    public function isEnabled(): bool
    {
        return (bool) config('external_jobs.sources.remotive.enabled');
    }

    public function fetch(?string $keywords = null, ?string $location = null): array
    {
        $config = config('external_jobs.sources.remotive');

        try {
            $response = Http::timeout(config('external_jobs.timeout', 15))
                ->acceptJson()
                ->get($config['url'], array_filter([
                    'category' => $config['category'] ?? null,
                    'search' => $keywords,
                ]));
        } catch (ConnectionException $e) {
            throw new ExternalJobsException('Remotive injoignable : '.$e->getMessage(), previous: $e);
        }

        if (! $response->successful() || ! is_array($response->json('jobs'))) {
            throw new ExternalJobsException("Remotive a répondu {$response->status()}.");
        }

        $jobs = [];
        foreach ($response->json('jobs') as $job) {
            if (empty($job['id']) || empty($job['title']) || empty($job['url'])) {
                continue;
            }

            $jobs[] = new ExternalJobData(
                externalId: (string) $job['id'],
                title: (string) $job['title'],
                url: (string) $job['url'],
                company: $job['company_name'] ?? null,
                location: $job['candidate_required_location'] ?? null,
                remote: true,
                contractType: $job['job_type'] ?? null,
                salary: $job['salary'] ?? null,
                text: $job['description'] ?? null,
                publishedAt: $this->date($job['publication_date'] ?? null),
            );
        }

        return $jobs;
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
