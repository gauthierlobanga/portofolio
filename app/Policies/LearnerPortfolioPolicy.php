<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\LearnerPortfolio;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class LearnerPortfolioPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:LearnerPortfolio');
    }

    public function view(AuthUser $authUser, LearnerPortfolio $learnerPortfolio): bool
    {
        return $authUser->can('View:LearnerPortfolio');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:LearnerPortfolio');
    }

    public function update(AuthUser $authUser, LearnerPortfolio $learnerPortfolio): bool
    {
        return $authUser->can('Update:LearnerPortfolio');
    }

    public function delete(AuthUser $authUser, LearnerPortfolio $learnerPortfolio): bool
    {
        return $authUser->can('Delete:LearnerPortfolio');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:LearnerPortfolio');
    }

    public function restore(AuthUser $authUser, LearnerPortfolio $learnerPortfolio): bool
    {
        return $authUser->can('Restore:LearnerPortfolio');
    }

    public function forceDelete(AuthUser $authUser, LearnerPortfolio $learnerPortfolio): bool
    {
        return $authUser->can('ForceDelete:LearnerPortfolio');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:LearnerPortfolio');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:LearnerPortfolio');
    }

    public function replicate(AuthUser $authUser, LearnerPortfolio $learnerPortfolio): bool
    {
        return $authUser->can('Replicate:LearnerPortfolio');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:LearnerPortfolio');
    }
}
