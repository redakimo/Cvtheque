<?php

namespace App\Repositories;

use App\Models\JobOffer;
use App\Services\ElasticsearchService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class JobOfferRepository
{
    public function __construct(
        private readonly ElasticsearchService $elasticsearch,
    ) {}

    public function findById(int $id): ?JobOffer
    {
        return JobOffer::with(['company', 'recruiter.user', 'skills', 'category'])->find($id);
    }

    public function findBySlug(string $slug): ?JobOffer
    {
        return JobOffer::with(['company', 'recruiter.user', 'skills', 'category'])->where('slug', $slug)->first();
    }

    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return JobOffer::with(['company', 'skills'])
            ->published()
            ->when(!empty($filters['query']), fn ($q) => $q->where(fn ($sq) =>
                $sq->where('title', 'ilike', "%{$filters['query']}%")
                   ->orWhere('description', 'ilike', "%{$filters['query']}%")
            ))
            ->when(!empty($filters['city']), fn ($q) => $q->where('city', $filters['city']))
            ->when(!empty($filters['contract_type']), fn ($q) => $q->where('contract_type', $filters['contract_type']))
            ->when(isset($filters['remote']), fn ($q) => $q->where('remote', $filters['remote']))
            ->when(!empty($filters['skills']), fn ($q) => $q->whereHas('skills',
                fn ($sq) => $sq->whereIn('name', (array) $filters['skills'])
            ))
            ->when(!empty($filters['salary_min']), fn ($q) => $q->where('salary_max', '>=', $filters['salary_min']))
            ->orderByDesc('is_featured')
            ->orderByDesc('is_urgent')
            ->orderByDesc('published_at')
            ->paginate($perPage);
    }

    public function search(array $filters, int $perPage = 15): array
    {
        $page = request()->input('page', 1);
        return $this->elasticsearch->searchJobs($filters, $page, $perPage);
    }

    public function create(array $data): JobOffer
    {
        return JobOffer::create($data);
    }

    public function update(JobOffer $job, array $data): JobOffer
    {
        $job->update($data);
        return $job->fresh();
    }

    public function publish(JobOffer $job): JobOffer
    {
        $job->update(['status' => 'published', 'published_at' => now()]);
        $this->elasticsearch->indexJob($job);
        return $job;
    }

    public function archive(JobOffer $job): JobOffer
    {
        $job->update(['status' => 'archived']);
        $this->elasticsearch->deleteJob($job->id);
        return $job;
    }

    public function getForRecruiter(int $recruiterId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return JobOffer::with(['company', 'applications'])
            ->where('recruiter_id', $recruiterId)
            ->when(!empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }
}
