<?php

namespace App\Repositories;

use App\Models\Candidate;
use App\Repositories\Contracts\CandidateRepositoryInterface;
use App\Services\ElasticsearchService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class CandidateRepository implements CandidateRepositoryInterface
{
    public function __construct(
        private readonly ElasticsearchService $elasticsearch,
    ) {}

    public function findById(int $id): ?Candidate
    {
        return Candidate::with(['user', 'skills', 'languages', 'experiences', 'educations'])->find($id);
    }

    public function findByUserId(int $userId): ?Candidate
    {
        return Candidate::with(['user', 'skills', 'languages'])->where('user_id', $userId)->first();
    }

    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return Candidate::with(['user', 'skills'])
            ->whereHas('user', fn ($q) => $q->where('status', 'active'))
            ->whereIn('privacy_level', ['public', 'restricted'])
            ->when(!empty($filters['city']), fn ($q) => $q->where('city', $filters['city']))
            ->when(!empty($filters['availability']), fn ($q) => $q->where('availability', $filters['availability']))
            ->when(!empty($filters['contract_type']), fn ($q) => $q->where('contract_type', $filters['contract_type']))
            ->when(isset($filters['remote']), fn ($q) => $q->where('remote_work', $filters['remote']))
            ->when(!empty($filters['skills']), fn ($q) => $q->whereHas('skills',
                fn ($sq) => $sq->whereIn('name', (array) $filters['skills'])
            ))
            ->latest('last_active_at')
            ->paginate($perPage);
    }

    public function search(array $filters, int $perPage = 15): array
    {
        $page = request()->input('page', 1);
        return $this->elasticsearch->searchCandidates($filters, $page, $perPage);
    }

    public function create(array $data): Candidate
    {
        return Candidate::create($data);
    }

    public function update(Candidate $candidate, array $data): Candidate
    {
        $candidate->update($data);
        return $candidate->fresh();
    }

    public function delete(Candidate $candidate): bool
    {
        $this->elasticsearch->deleteCandidate($candidate->id);
        return $candidate->delete();
    }

    public function getTopProfiles(int $limit = 10): Collection
    {
        return Candidate::with(['user', 'skills'])
            ->whereIn('privacy_level', ['public', 'restricted'])
            ->where('profile_completion', '>=', 70)
            ->orderByDesc('profile_completion')
            ->limit($limit)
            ->get();
    }
}
