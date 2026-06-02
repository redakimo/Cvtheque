<?php

namespace App\Services;

use App\Models\Candidate;
use App\Models\JobOffer;
use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\ClientBuilder;

class ElasticsearchService
{
    private Client $client;

    private const CANDIDATES_INDEX = 'cvtheque_candidates';
    private const JOBS_INDEX = 'cvtheque_jobs';

    public function __construct()
    {
        $host = config('services.elasticsearch.host', 'localhost');
        $port = config('services.elasticsearch.port', 9200);
        $scheme = config('services.elasticsearch.scheme', 'http');

        $this->client = ClientBuilder::create()
            ->setHosts(["{$scheme}://{$host}:{$port}"])
            ->build();
    }

    // ─── Index Management ────────────────────────────────────────────────────
    public function createIndices(): void
    {
        $this->createCandidatesIndex();
        $this->createJobsIndex();
    }

    private function createCandidatesIndex(): void
    {
        if ($this->client->indices()->exists(['index' => self::CANDIDATES_INDEX])->asBool()) {
            return;
        }

        $this->client->indices()->create([
            'index' => self::CANDIDATES_INDEX,
            'body' => [
                'settings' => [
                    'number_of_shards' => 1,
                    'number_of_replicas' => 0,
                    'analysis' => [
                        'analyzer' => [
                            'french_analyzer' => [
                                'type' => 'custom',
                                'tokenizer' => 'standard',
                                'filter' => ['lowercase', 'french_stop', 'french_stemmer'],
                            ],
                        ],
                        'filter' => [
                            'french_stop' => ['type' => 'stop', 'stopwords' => '_french_'],
                            'french_stemmer' => ['type' => 'stemmer', 'language' => 'light_french'],
                        ],
                    ],
                ],
                'mappings' => [
                    'properties' => [
                        'id' => ['type' => 'integer'],
                        'user_id' => ['type' => 'integer'],
                        'full_name' => ['type' => 'text', 'analyzer' => 'french_analyzer'],
                        'headline' => ['type' => 'text', 'analyzer' => 'french_analyzer'],
                        'summary' => ['type' => 'text', 'analyzer' => 'french_analyzer'],
                        'city' => ['type' => 'keyword', 'fields' => ['text' => ['type' => 'text']]],
                        'country' => ['type' => 'keyword'],
                        'availability' => ['type' => 'keyword'],
                        'contract_type' => ['type' => 'keyword'],
                        'salary_min' => ['type' => 'float'],
                        'salary_max' => ['type' => 'float'],
                        'remote_work' => ['type' => 'boolean'],
                        'open_to_relocation' => ['type' => 'boolean'],
                        'privacy_level' => ['type' => 'keyword'],
                        'skills' => ['type' => 'keyword'],
                        'languages' => ['type' => 'keyword'],
                        'experience_years' => ['type' => 'float'],
                        'education_level' => ['type' => 'keyword'],
                        'location' => ['type' => 'geo_point'],
                        'updated_at' => ['type' => 'date'],
                    ],
                ],
            ],
        ]);
    }

    private function createJobsIndex(): void
    {
        if ($this->client->indices()->exists(['index' => self::JOBS_INDEX])->asBool()) {
            return;
        }

        $this->client->indices()->create([
            'index' => self::JOBS_INDEX,
            'body' => [
                'settings' => [
                    'number_of_shards' => 1,
                    'number_of_replicas' => 0,
                    'analysis' => [
                        'analyzer' => [
                            'french_analyzer' => [
                                'type' => 'custom',
                                'tokenizer' => 'standard',
                                'filter' => ['lowercase', 'french_stop', 'french_stemmer'],
                            ],
                        ],
                        'filter' => [
                            'french_stop' => ['type' => 'stop', 'stopwords' => '_french_'],
                            'french_stemmer' => ['type' => 'stemmer', 'language' => 'light_french'],
                        ],
                    ],
                ],
                'mappings' => [
                    'properties' => [
                        'id' => ['type' => 'integer'],
                        'title' => ['type' => 'text', 'analyzer' => 'french_analyzer'],
                        'description' => ['type' => 'text', 'analyzer' => 'french_analyzer'],
                        'company_name' => ['type' => 'keyword', 'fields' => ['text' => ['type' => 'text']]],
                        'city' => ['type' => 'keyword'],
                        'country' => ['type' => 'keyword'],
                        'contract_type' => ['type' => 'keyword'],
                        'experience_level' => ['type' => 'keyword'],
                        'experience_years_min' => ['type' => 'integer'],
                        'experience_years_max' => ['type' => 'integer'],
                        'salary_min' => ['type' => 'float'],
                        'salary_max' => ['type' => 'float'],
                        'remote' => ['type' => 'boolean'],
                        'remote_type' => ['type' => 'keyword'],
                        'skills' => ['type' => 'keyword'],
                        'status' => ['type' => 'keyword'],
                        'published_at' => ['type' => 'date'],
                        'expires_at' => ['type' => 'date'],
                        'location' => ['type' => 'geo_point'],
                        'is_urgent' => ['type' => 'boolean'],
                        'is_featured' => ['type' => 'boolean'],
                    ],
                ],
            ],
        ]);
    }

    // ─── Indexing ────────────────────────────────────────────────────────────
    public function indexCandidate(Candidate $candidate): void
    {
        $candidate->loadMissing(['user', 'skills', 'languages', 'experiences']);

        $totalMonths = $candidate->experiences->sum('duration_months');

        $doc = [
            'id' => $candidate->id,
            'user_id' => $candidate->user_id,
            'full_name' => $candidate->user->full_name,
            'headline' => $candidate->headline,
            'summary' => $candidate->summary,
            'city' => $candidate->city,
            'country' => $candidate->country,
            'availability' => $candidate->availability,
            'contract_type' => $candidate->contract_type,
            'salary_min' => $candidate->salary_min,
            'salary_max' => $candidate->salary_max,
            'remote_work' => $candidate->remote_work,
            'open_to_relocation' => $candidate->open_to_relocation,
            'privacy_level' => $candidate->privacy_level,
            'skills' => $candidate->skills->pluck('name')->toArray(),
            'languages' => $candidate->languages->pluck('name')->toArray(),
            'experience_years' => round($totalMonths / 12, 1),
            'updated_at' => $candidate->updated_at->toIso8601String(),
        ];

        if ($candidate->latitude && $candidate->longitude) {
            $doc['location'] = ['lat' => $candidate->latitude, 'lon' => $candidate->longitude];
        }

        $this->client->index([
            'index' => self::CANDIDATES_INDEX,
            'id' => $candidate->id,
            'body' => $doc,
        ]);
    }

    public function indexJob(JobOffer $job): void
    {
        $job->loadMissing(['company', 'skills']);

        $doc = [
            'id' => $job->id,
            'title' => $job->title,
            'description' => strip_tags($job->description),
            'company_name' => $job->company?->name,
            'city' => $job->city,
            'country' => $job->country,
            'contract_type' => $job->contract_type,
            'experience_level' => $job->experience_level,
            'experience_years_min' => $job->experience_years_min,
            'experience_years_max' => $job->experience_years_max,
            'salary_min' => $job->salary_min,
            'salary_max' => $job->salary_max,
            'remote' => $job->remote,
            'remote_type' => $job->remote_type,
            'skills' => $job->skills->pluck('name')->toArray(),
            'status' => $job->status,
            'published_at' => $job->published_at?->toIso8601String(),
            'expires_at' => $job->expires_at?->toIso8601String(),
            'is_urgent' => $job->is_urgent,
            'is_featured' => $job->is_featured,
        ];

        if ($job->latitude && $job->longitude) {
            $doc['location'] = ['lat' => $job->latitude, 'lon' => $job->longitude];
        }

        $this->client->index([
            'index' => self::JOBS_INDEX,
            'id' => $job->id,
            'body' => $doc,
        ]);
    }

    public function deleteCandidate(int $id): void
    {
        try {
            $this->client->delete(['index' => self::CANDIDATES_INDEX, 'id' => $id]);
        } catch (\Exception) {}
    }

    public function deleteJob(int $id): void
    {
        try {
            $this->client->delete(['index' => self::JOBS_INDEX, 'id' => $id]);
        } catch (\Exception) {}
    }

    // ─── Search ──────────────────────────────────────────────────────────────
    public function searchCandidates(array $filters, int $page = 1, int $perPage = 20): array
    {
        $must = [
            ['terms' => ['privacy_level' => ['public', 'restricted']]],
        ];

        if (!empty($filters['query'])) {
            $must[] = [
                'multi_match' => [
                    'query' => $filters['query'],
                    'fields' => ['full_name^2', 'headline^2', 'summary', 'skills'],
                    'type' => 'best_fields',
                    'fuzziness' => 'AUTO',
                ],
            ];
        }

        $filter = [];
        if (!empty($filters['skills'])) {
            $filter[] = ['terms' => ['skills' => (array) $filters['skills']]];
        }
        if (!empty($filters['city'])) {
            $filter[] = ['term' => ['city' => $filters['city']]];
        }
        if (!empty($filters['availability'])) {
            $filter[] = ['term' => ['availability' => $filters['availability']]];
        }
        if (!empty($filters['contract_type'])) {
            $filter[] = ['term' => ['contract_type' => $filters['contract_type']]];
        }
        if (isset($filters['remote']) && $filters['remote']) {
            $filter[] = ['term' => ['remote_work' => true]];
        }
        if (!empty($filters['experience_min'])) {
            $filter[] = ['range' => ['experience_years' => ['gte' => $filters['experience_min']]]];
        }

        $query = ['bool' => ['must' => $must, 'filter' => $filter]];

        $response = $this->client->search([
            'index' => self::CANDIDATES_INDEX,
            'body' => [
                'from' => ($page - 1) * $perPage,
                'size' => $perPage,
                'query' => $query,
                'sort' => [['_score' => 'desc'], ['updated_at' => 'desc']],
                'highlight' => [
                    'fields' => ['full_name' => new \stdClass(), 'headline' => new \stdClass()],
                ],
            ],
        ]);

        return $this->formatResponse($response->asArray());
    }

    public function searchJobs(array $filters, int $page = 1, int $perPage = 20): array
    {
        $must = [
            ['term' => ['status' => 'published']],
        ];

        if (!empty($filters['query'])) {
            $must[] = [
                'multi_match' => [
                    'query' => $filters['query'],
                    'fields' => ['title^3', 'description^1', 'company_name^2', 'skills^2'],
                    'type' => 'best_fields',
                    'fuzziness' => 'AUTO',
                ],
            ];
        }

        $filter = [];
        if (!empty($filters['contract_type'])) {
            $filter[] = ['term' => ['contract_type' => $filters['contract_type']]];
        }
        if (!empty($filters['city'])) {
            $filter[] = ['term' => ['city' => $filters['city']]];
        }
        if (!empty($filters['skills'])) {
            $filter[] = ['terms' => ['skills' => (array) $filters['skills']]];
        }
        if (isset($filters['remote']) && $filters['remote']) {
            $filter[] = ['term' => ['remote' => true]];
        }
        if (!empty($filters['salary_min'])) {
            $filter[] = ['range' => ['salary_max' => ['gte' => $filters['salary_min']]]];
        }

        $query = ['bool' => ['must' => $must, 'filter' => $filter]];

        $sort = [['is_featured' => 'desc'], ['is_urgent' => 'desc'], ['_score' => 'desc'], ['published_at' => 'desc']];

        $response = $this->client->search([
            'index' => self::JOBS_INDEX,
            'body' => [
                'from' => ($page - 1) * $perPage,
                'size' => $perPage,
                'query' => $query,
                'sort' => $sort,
                'highlight' => ['fields' => ['title' => new \stdClass(), 'description' => ['number_of_fragments' => 1]]],
            ],
        ]);

        return $this->formatResponse($response->asArray());
    }

    private function formatResponse(array $response): array
    {
        $hits = $response['hits'] ?? [];
        return [
            'total' => $hits['total']['value'] ?? 0,
            'hits' => array_map(fn ($hit) => array_merge(
                $hit['_source'],
                ['_score' => $hit['_score'], '_highlight' => $hit['highlight'] ?? []]
            ), $hits['hits'] ?? []),
        ];
    }

    public function ping(): bool
    {
        try {
            return $this->client->ping()->asBool();
        } catch (\Exception) {
            return false;
        }
    }
}
