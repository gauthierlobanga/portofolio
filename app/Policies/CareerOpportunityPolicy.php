<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CareerOpportunity;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class CareerOpportunityPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CareerOpportunity');
    }

    public function view(AuthUser $authUser, CareerOpportunity $careerOpportunity): bool
    {
        return $authUser->can('View:CareerOpportunity');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CareerOpportunity');
    }

    public function update(AuthUser $authUser, CareerOpportunity $careerOpportunity): bool
    {
        return $authUser->can('Update:CareerOpportunity');
    }

    public function delete(AuthUser $authUser, CareerOpportunity $careerOpportunity): bool
    {
        return $authUser->can('Delete:CareerOpportunity');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CareerOpportunity');
    }

    public function restore(AuthUser $authUser, CareerOpportunity $careerOpportunity): bool
    {
        return $authUser->can('Restore:CareerOpportunity');
    }

    public function forceDelete(AuthUser $authUser, CareerOpportunity $careerOpportunity): bool
    {
        return $authUser->can('ForceDelete:CareerOpportunity');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CareerOpportunity');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CareerOpportunity');
    }

    public function replicate(AuthUser $authUser, CareerOpportunity $careerOpportunity): bool
    {
        return $authUser->can('Replicate:CareerOpportunity');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CareerOpportunity');
    }
}
