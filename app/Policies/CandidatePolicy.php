<?php

namespace App\Policies;

use App\Models\Candidate;
use App\Models\User;

class CandidatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRecruiter() || $user->isAdmin();
    }

    public function view(User $user, Candidate $candidate): bool
    {
        if ($user->isAdmin()) return true;
        if ($user->id === $candidate->user_id) return true;
        if ($user->isRecruiter()) {
            return in_array($candidate->privacy_level, ['public', 'restricted']);
        }
        return false;
    }

    public function update(User $user, Candidate $candidate): bool
    {
        return $user->id === $candidate->user_id || $user->isAdmin();
    }

    public function delete(User $user, Candidate $candidate): bool
    {
        return $user->id === $candidate->user_id || $user->isAdmin();
    }
}
