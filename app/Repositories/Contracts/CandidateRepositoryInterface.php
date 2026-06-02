<?php

namespace App\Repositories\Contracts;

use App\Models\Candidate;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface CandidateRepositoryInterface
{
    public function findById(int $id): ?Candidate;
    public function findByUserId(int $userId): ?Candidate;
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator;
    public function search(array $filters, int $perPage = 15): array;
    public function create(array $data): Candidate;
    public function update(Candidate $candidate, array $data): Candidate;
    public function delete(Candidate $candidate): bool;
    public function getTopProfiles(int $limit = 10): Collection;
}
