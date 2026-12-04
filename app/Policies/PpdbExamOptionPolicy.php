<?php

namespace App\Policies;

use App\Models\PpdbExamOption;
use App\Models\PpdbExamQuestion;
use App\Models\User;

class PpdbExamOptionPolicy
{
    private function canManage(User $user): bool
    {
        return $user->isActive() && ($user->isAdmin() || $user->isSuperAdmin());
    }

    public function view(User $user, PpdbExamOption $option): bool
    {
        return $this->canManage($user);
    }

    public function create(User $user, PpdbExamQuestion $question): bool
    {
        $version = $question->version()->first();

        return $this->canManage($user) && $question->exists && $version !== null && ! $version->isLocked();
    }

    public function update(User $user, PpdbExamOption $option): bool
    {
        $question = $option->question()->first();

        return $option->exists && $question !== null && $this->create($user, $question);
    }

    public function delete(User $user, PpdbExamOption $option): bool
    {
        return $this->update($user, $option);
    }
}
