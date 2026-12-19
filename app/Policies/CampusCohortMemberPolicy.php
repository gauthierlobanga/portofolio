<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CampusCohortMember;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class CampusCohortMemberPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CampusCohortMember');
    }

    public function view(AuthUser $authUser, CampusCohortMember $campusCohortMember): bool
    {
        return $authUser->can('View:CampusCohortMember');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CampusCohortMember');
    }

    public function update(AuthUser $authUser, CampusCohortMember $campusCohortMember): bool
    {
        return $authUser->can('Update:CampusCohortMember');
    }

    public function delete(AuthUser $authUser, CampusCohortMember $campusCohortMember): bool
    {
        return $authUser->can('Delete:CampusCohortMember');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CampusCohortMember');
    }

    public function restore(AuthUser $authUser, CampusCohortMember $campusCohortMember): bool
    {
        return $authUser->can('Restore:CampusCohortMember');
    }

    public function forceDelete(AuthUser $authUser, CampusCohortMember $campusCohortMember): bool
    {
        return $authUser->can('ForceDelete:CampusCohortMember');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CampusCohortMember');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CampusCohortMember');
    }

    public function replicate(AuthUser $authUser, CampusCohortMember $campusCohortMember): bool
    {
        return $authUser->can('Replicate:CampusCohortMember');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CampusCohortMember');
    }
}
