<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\UserModuleProgress;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class UserModuleProgressPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:UserModuleProgress');
    }

    public function view(AuthUser $authUser, UserModuleProgress $userModuleProgress): bool
    {
        return $authUser->can('View:UserModuleProgress');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:UserModuleProgress');
    }

    public function update(AuthUser $authUser, UserModuleProgress $userModuleProgress): bool
    {
        return $authUser->can('Update:UserModuleProgress');
    }

    public function delete(AuthUser $authUser, UserModuleProgress $userModuleProgress): bool
    {
        return $authUser->can('Delete:UserModuleProgress');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:UserModuleProgress');
    }

    public function restore(AuthUser $authUser, UserModuleProgress $userModuleProgress): bool
    {
        return $authUser->can('Restore:UserModuleProgress');
    }

    public function forceDelete(AuthUser $authUser, UserModuleProgress $userModuleProgress): bool
    {
        return $authUser->can('ForceDelete:UserModuleProgress');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:UserModuleProgress');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:UserModuleProgress');
    }

    public function replicate(AuthUser $authUser, UserModuleProgress $userModuleProgress): bool
    {
        return $authUser->can('Replicate:UserModuleProgress');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:UserModuleProgress');
    }
}
