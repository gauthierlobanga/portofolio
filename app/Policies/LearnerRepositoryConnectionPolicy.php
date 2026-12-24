<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\LearnerRepositoryConnection;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class LearnerRepositoryConnectionPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:LearnerRepositoryConnection');
    }

    public function view(AuthUser $authUser, LearnerRepositoryConnection $learnerRepositoryConnection): bool
    {
        return $authUser->can('View:LearnerRepositoryConnection');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:LearnerRepositoryConnection');
    }

    public function update(AuthUser $authUser, LearnerRepositoryConnection $learnerRepositoryConnection): bool
    {
        return $authUser->can('Update:LearnerRepositoryConnection');
    }

    public function delete(AuthUser $authUser, LearnerRepositoryConnection $learnerRepositoryConnection): bool
    {
        return $authUser->can('Delete:LearnerRepositoryConnection');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:LearnerRepositoryConnection');
    }

    public function restore(AuthUser $authUser, LearnerRepositoryConnection $learnerRepositoryConnection): bool
    {
        return $authUser->can('Restore:LearnerRepositoryConnection');
    }

    public function forceDelete(AuthUser $authUser, LearnerRepositoryConnection $learnerRepositoryConnection): bool
    {
        return $authUser->can('ForceDelete:LearnerRepositoryConnection');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:LearnerRepositoryConnection');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:LearnerRepositoryConnection');
    }

    public function replicate(AuthUser $authUser, LearnerRepositoryConnection $learnerRepositoryConnection): bool
    {
        return $authUser->can('Replicate:LearnerRepositoryConnection');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:LearnerRepositoryConnection');
    }
}
