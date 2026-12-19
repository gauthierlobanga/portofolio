<?php

namespace App\Policies;

use App\Models\CampusInstitution;
use App\Models\User;

class CampusInstitutionPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $this->canManageCampus($user);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, CampusInstitution $campusInstitution): bool
    {
        return $this->canManageCampus($user);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $this->canManageCampus($user);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, CampusInstitution $campusInstitution): bool
    {
        return $this->canManageCampus($user);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, CampusInstitution $campusInstitution): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, CampusInstitution $campusInstitution): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, CampusInstitution $campusInstitution): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    public function replicate(User $user, CampusInstitution $campusInstitution): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return false;
    }

    private function canManageCampus(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'admin', 'Manager']);
    }
}
