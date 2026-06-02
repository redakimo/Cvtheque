<?php

namespace App\Policies;

use App\Models\Cv;
use App\Models\User;

class CvPolicy
{
    public function view(User $user, Cv $cv): bool
    {
        if ($user->id === $cv->candidate->user_id) return true;
        if ($user->isAdmin()) return true;
        if ($user->isRecruiter() && $cv->is_public) return true;
        return false;
    }

    public function update(User $user, Cv $cv): bool
    {
        return $user->id === $cv->candidate->user_id;
    }

    public function delete(User $user, Cv $cv): bool
    {
        return $user->id === $cv->candidate->user_id || $user->isAdmin();
    }
}
