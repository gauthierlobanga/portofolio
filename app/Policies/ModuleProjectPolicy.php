<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ModuleProject;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class ModuleProjectPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ModuleProject');
    }

    public function view(AuthUser $authUser, ModuleProject $moduleProject): bool
    {
        return $authUser->can('View:ModuleProject');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ModuleProject');
    }

    public function update(AuthUser $authUser, ModuleProject $moduleProject): bool
    {
        return $authUser->can('Update:ModuleProject');
    }

    public function delete(AuthUser $authUser, ModuleProject $moduleProject): bool
    {
        return $authUser->can('Delete:ModuleProject');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:ModuleProject');
    }

    public function restore(AuthUser $authUser, ModuleProject $moduleProject): bool
    {
        return $authUser->can('Restore:ModuleProject');
    }

    public function forceDelete(AuthUser $authUser, ModuleProject $moduleProject): bool
    {
        return $authUser->can('ForceDelete:ModuleProject');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ModuleProject');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ModuleProject');
    }

    public function replicate(AuthUser $authUser, ModuleProject $moduleProject): bool
    {
        return $authUser->can('Replicate:ModuleProject');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ModuleProject');
    }
}
