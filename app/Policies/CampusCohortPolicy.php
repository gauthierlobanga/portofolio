<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CampusCohort;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class CampusCohortPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CampusCohort');
    }

    public function view(AuthUser $authUser, CampusCohort $campusCohort): bool
    {
        return $authUser->can('View:CampusCohort');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CampusCohort');
    }

    public function update(AuthUser $authUser, CampusCohort $campusCohort): bool
    {
        return $authUser->can('Update:CampusCohort');
    }

    public function delete(AuthUser $authUser, CampusCohort $campusCohort): bool
    {
        return $authUser->can('Delete:CampusCohort');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CampusCohort');
    }

    public function restore(AuthUser $authUser, CampusCohort $campusCohort): bool
    {
        return $authUser->can('Restore:CampusCohort');
    }

    public function forceDelete(AuthUser $authUser, CampusCohort $campusCohort): bool
    {
        return $authUser->can('ForceDelete:CampusCohort');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CampusCohort');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CampusCohort');
    }

    public function replicate(AuthUser $authUser, CampusCohort $campusCohort): bool
    {
        return $authUser->can('Replicate:CampusCohort');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CampusCohort');
    }
}
