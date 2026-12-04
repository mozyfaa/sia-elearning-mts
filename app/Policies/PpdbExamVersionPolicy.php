<?php

namespace App\Policies;

use App\Models\PpdbExamVersion;
use App\Models\User;

class PpdbExamVersionPolicy
{
    private function canManage(User $user): bool
    {
        return $user->isActive() && ($user->isAdmin() || $user->isSuperAdmin());
    }

    public function viewAny(User $user): bool
    {
        return $this->canManage($user);
    }

    public function view(User $user, PpdbExamVersion $version): bool
    {
        return $this->canManage($user);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, PpdbExamVersion $version): bool
    {
        return $this->canManage($user) && $version->exists && ! $version->isLocked();
    }

    public function delete(User $user, PpdbExamVersion $version): bool
    {
        return $this->update($user, $version);
    }

    public function publish(User $user, PpdbExamVersion $version): bool
    {
        return $this->update($user, $version);
    }
}
