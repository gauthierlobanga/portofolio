<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CampusInstitution;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class CampusInstitutionPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CampusInstitution');
    }

    public function view(AuthUser $authUser, CampusInstitution $campusInstitution): bool
    {
        return $authUser->can('View:CampusInstitution');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CampusInstitution');
    }

    public function update(AuthUser $authUser, CampusInstitution $campusInstitution): bool
    {
        return $authUser->can('Update:CampusInstitution');
    }

    public function delete(AuthUser $authUser, CampusInstitution $campusInstitution): bool
    {
        return $authUser->can('Delete:CampusInstitution');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CampusInstitution');
    }

    public function restore(AuthUser $authUser, CampusInstitution $campusInstitution): bool
    {
        return $authUser->can('Restore:CampusInstitution');
    }

    public function forceDelete(AuthUser $authUser, CampusInstitution $campusInstitution): bool
    {
        return $authUser->can('ForceDelete:CampusInstitution');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CampusInstitution');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CampusInstitution');
    }

    public function replicate(AuthUser $authUser, CampusInstitution $campusInstitution): bool
    {
        return $authUser->can('Replicate:CampusInstitution');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CampusInstitution');
    }
}
