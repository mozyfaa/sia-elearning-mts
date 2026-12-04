<?php

namespace App\Policies;

use App\Models\PpdbExamQuestion;
use App\Models\PpdbExamVersion;
use App\Models\User;

class PpdbExamQuestionPolicy
{
    private function canManage(User $user): bool
    {
        return $user->isActive() && ($user->isAdmin() || $user->isSuperAdmin());
    }

    public function view(User $user, PpdbExamQuestion $question): bool
    {
        return $this->canManage($user);
    }

    public function create(User $user, PpdbExamVersion $version): bool
    {
        return $this->canManage($user) && $version->exists && ! $version->isLocked();
    }

    public function update(User $user, PpdbExamQuestion $question): bool
    {
        $version = $question->version()->first();

        return $this->canManage($user) && $question->exists && $version !== null && ! $version->isLocked();
    }

    public function delete(User $user, PpdbExamQuestion $question): bool
    {
        return $this->update($user, $question);
    }
}
