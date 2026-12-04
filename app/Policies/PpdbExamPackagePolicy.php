<?php

namespace App\Policies;

use App\Models\PpdbExamPackage;
use App\Models\User;

class PpdbExamPackagePolicy
{
    private function canManage(User $user): bool
    {
        return $user->isActive() && ($user->isAdmin() || $user->isSuperAdmin());
    }

    public function viewAny(User $user): bool
    {
        return $this->canManage($user);
    }

    public function view(User $user, PpdbExamPackage $package): bool
    {
        return $this->canManage($user);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, PpdbExamPackage $package): bool
    {
        return $this->canManage($user);
    }
}
