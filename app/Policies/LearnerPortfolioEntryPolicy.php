<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\LearnerPortfolioEntry;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class LearnerPortfolioEntryPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:LearnerPortfolioEntry');
    }

    public function view(AuthUser $authUser, LearnerPortfolioEntry $learnerPortfolioEntry): bool
    {
        return $authUser->can('View:LearnerPortfolioEntry');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:LearnerPortfolioEntry');
    }

    public function update(AuthUser $authUser, LearnerPortfolioEntry $learnerPortfolioEntry): bool
    {
        return $authUser->can('Update:LearnerPortfolioEntry');
    }

    public function delete(AuthUser $authUser, LearnerPortfolioEntry $learnerPortfolioEntry): bool
    {
        return $authUser->can('Delete:LearnerPortfolioEntry');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:LearnerPortfolioEntry');
    }

    public function restore(AuthUser $authUser, LearnerPortfolioEntry $learnerPortfolioEntry): bool
    {
        return $authUser->can('Restore:LearnerPortfolioEntry');
    }

    public function forceDelete(AuthUser $authUser, LearnerPortfolioEntry $learnerPortfolioEntry): bool
    {
        return $authUser->can('ForceDelete:LearnerPortfolioEntry');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:LearnerPortfolioEntry');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:LearnerPortfolioEntry');
    }

    public function replicate(AuthUser $authUser, LearnerPortfolioEntry $learnerPortfolioEntry): bool
    {
        return $authUser->can('Replicate:LearnerPortfolioEntry');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:LearnerPortfolioEntry');
    }
}
