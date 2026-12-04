<?php

namespace App\Policies;

use App\Models\PpdbExamAssignment;
use App\Models\User;

class PpdbExamAssignmentPolicy
{
    private function canManage(User $user): bool
    {
        return $user->isActive() && ($user->isAdmin() || $user->isSuperAdmin());
    }

    public function viewAny(User $user): bool
    {
        return $this->canManage($user);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function view(User $user, PpdbExamAssignment $assignment): bool
    {
        if ($this->canManage($user)) {
            return true;
        }

        return $user->isActive() && $user->isSiswa() && $user->exists && $assignment->exists
            && PpdbExamAssignment::query()->whereKey($assignment->getKey())
                ->whereHas('registration', fn ($query) => $query->where('user_id', $user->getKey()))->exists();
    }
}
