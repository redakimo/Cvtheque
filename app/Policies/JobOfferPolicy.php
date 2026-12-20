<?php

namespace App\Policies;

use App\Models\JobOffer;
use App\Models\User;

class JobOfferPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    // ?User : les offres publiées doivent rester visibles pour les visiteurs non connectés
    public function view(?User $user, JobOffer $jobOffer): bool
    {
        if ($user?->isAdmin()) return true;
        if ($user?->isRecruiter() && $user->recruiter?->id === $jobOffer->recruiter_id) return true;
        return $jobOffer->status === 'published';
    }

    public function create(User $user): bool
    {
        return $user->isRecruiter() && $user->recruiter?->can_publish;
    }

    public function update(User $user, JobOffer $jobOffer): bool
    {
        if ($user->isAdmin()) return true;
        return $user->isRecruiter() && $user->recruiter?->id === $jobOffer->recruiter_id;
    }

    public function delete(User $user, JobOffer $jobOffer): bool
    {
        if ($user->isAdmin()) return true;
        return $user->isRecruiter() && $user->recruiter?->id === $jobOffer->recruiter_id;
    }

    public function publish(User $user, JobOffer $jobOffer): bool
    {
        return $this->update($user, $jobOffer) && $jobOffer->status !== 'published';
    }
}
