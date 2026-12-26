<?php

namespace App\Policies;

use App\Models\LearningRelease;
use App\Models\User;

class LearningReleasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isSuperAdmin($user);
    }

    public function view(User $user, LearningRelease $learningRelease): bool
    {
        return $this->isSuperAdmin($user);
    }

    public function create(User $user): bool
    {
        return $this->isSuperAdmin($user);
    }

    public function update(User $user, LearningRelease $learningRelease): bool
    {
        return $this->isSuperAdmin($user);
    }

    public function delete(User $user, LearningRelease $learningRelease): bool
    {
        return $this->isSuperAdmin($user);
    }

    public function restore(User $user, LearningRelease $learningRelease): bool
    {
        return $this->isSuperAdmin($user);
    }

    public function forceDelete(User $user, LearningRelease $learningRelease): bool
    {
        return $this->isSuperAdmin($user);
    }

    public function deleteAny(User $user): bool
    {
        return $this->isSuperAdmin($user);
    }

    private function isSuperAdmin(User $user): bool
    {
        return $user->is_active && $user->hasRole('super_admin');
    }
}
