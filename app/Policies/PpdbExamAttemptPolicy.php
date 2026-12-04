<?php

namespace App\Policies;

use App\Models\PpdbExamAttempt;
use App\Models\User;

class PpdbExamAttemptPolicy
{
    public function view(User $user, PpdbExamAttempt $attempt): bool
    {
        if ($user->isActive() && ($user->isAdmin() || $user->isSuperAdmin())) {
            return true;
        }

        return $user->isActive() && $user->isSiswa() && $user->exists && $attempt->exists
            && PpdbExamAttempt::query()->whereKey($attempt->getKey())
                ->whereHas('assignment.registration', fn ($query) => $query->where('user_id', $user->getKey()))->exists();
    }
}
