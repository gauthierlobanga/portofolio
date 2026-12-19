<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\LearningCredential;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class LearningCredentialPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:LearningCredential');
    }

    public function view(AuthUser $authUser, LearningCredential $learningCredential): bool
    {
        return $authUser->can('View:LearningCredential');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:LearningCredential');
    }

    public function update(AuthUser $authUser, LearningCredential $learningCredential): bool
    {
        return $authUser->can('Update:LearningCredential');
    }

    public function delete(AuthUser $authUser, LearningCredential $learningCredential): bool
    {
        return $authUser->can('Delete:LearningCredential');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:LearningCredential');
    }

    public function restore(AuthUser $authUser, LearningCredential $learningCredential): bool
    {
        return $authUser->can('Restore:LearningCredential');
    }

    public function forceDelete(AuthUser $authUser, LearningCredential $learningCredential): bool
    {
        return $authUser->can('ForceDelete:LearningCredential');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:LearningCredential');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:LearningCredential');
    }

    public function replicate(AuthUser $authUser, LearningCredential $learningCredential): bool
    {
        return $authUser->can('Replicate:LearningCredential');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:LearningCredential');
    }
}
