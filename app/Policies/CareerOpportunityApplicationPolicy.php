<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CareerOpportunityApplication;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class CareerOpportunityApplicationPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CareerOpportunityApplication');
    }

    public function view(AuthUser $authUser, CareerOpportunityApplication $careerOpportunityApplication): bool
    {
        return $authUser->can('View:CareerOpportunityApplication');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CareerOpportunityApplication');
    }

    public function update(AuthUser $authUser, CareerOpportunityApplication $careerOpportunityApplication): bool
    {
        return $authUser->can('Update:CareerOpportunityApplication');
    }

    public function delete(AuthUser $authUser, CareerOpportunityApplication $careerOpportunityApplication): bool
    {
        return $authUser->can('Delete:CareerOpportunityApplication');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CareerOpportunityApplication');
    }

    public function restore(AuthUser $authUser, CareerOpportunityApplication $careerOpportunityApplication): bool
    {
        return $authUser->can('Restore:CareerOpportunityApplication');
    }

    public function forceDelete(AuthUser $authUser, CareerOpportunityApplication $careerOpportunityApplication): bool
    {
        return $authUser->can('ForceDelete:CareerOpportunityApplication');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CareerOpportunityApplication');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CareerOpportunityApplication');
    }

    public function replicate(AuthUser $authUser, CareerOpportunityApplication $careerOpportunityApplication): bool
    {
        return $authUser->can('Replicate:CareerOpportunityApplication');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CareerOpportunityApplication');
    }
}
