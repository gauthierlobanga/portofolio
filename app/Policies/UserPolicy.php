<?php

namespace App\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;
use STS\FilamentImpersonate\Facades\Impersonation;

class UserPolicy
{
    use HandlesAuthorization;

    /**
     * Perform pre-authorization checks.
     */
    public function before(AuthUser $user, string $ability): ?bool
    {
        if ($user->hasRole('super_admin') || $user->hasRole('formateur') || $user->hasRole('editeur')) {
            return true;
        }

        return null;
    }

    public function viewAny(AuthUser $authUser): bool
    {
        if (Impersonation::isImpersonating()) {
            return true;
        }

        return $authUser->can('ViewAny User');
    }

    public function view(AuthUser $authUser): bool
    {
        return $authUser->can('View User');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create User');
    }

    public function update(AuthUser $authUser): bool
    {
        return $authUser->can('Update User');
    }

    public function delete(AuthUser $authUser): bool
    {
        return $authUser->can('Delete User');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny User');
    }

    public function restore(AuthUser $authUser): bool
    {
        return $authUser->can('Restore User');
    }

    public function forceDelete(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDelete User');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny User');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny User');
    }

    public function replicate(AuthUser $authUser): bool
    {
        return $authUser->can('Replicate User');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder User');
    }
}
