<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\LearningRelease;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class LearningReleasePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:LearningRelease');
    }

    public function view(AuthUser $authUser, LearningRelease $learningRelease): bool
    {
        return $authUser->can('View:LearningRelease');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:LearningRelease');
    }

    public function update(AuthUser $authUser, LearningRelease $learningRelease): bool
    {
        return $authUser->can('Update:LearningRelease');
    }

    public function delete(AuthUser $authUser, LearningRelease $learningRelease): bool
    {
        return $authUser->can('Delete:LearningRelease');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:LearningRelease');
    }

    public function restore(AuthUser $authUser, LearningRelease $learningRelease): bool
    {
        return $authUser->can('Restore:LearningRelease');
    }

    public function forceDelete(AuthUser $authUser, LearningRelease $learningRelease): bool
    {
        return $authUser->can('ForceDelete:LearningRelease');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:LearningRelease');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:LearningRelease');
    }

    public function replicate(AuthUser $authUser, LearningRelease $learningRelease): bool
    {
        return $authUser->can('Replicate:LearningRelease');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:LearningRelease');
    }
}
