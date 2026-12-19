<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PlatformAuditLog;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class PlatformAuditLogPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PlatformAuditLog');
    }

    public function view(AuthUser $authUser, PlatformAuditLog $platformAuditLog): bool
    {
        return $authUser->can('View:PlatformAuditLog');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PlatformAuditLog');
    }

    public function update(AuthUser $authUser, PlatformAuditLog $platformAuditLog): bool
    {
        return $authUser->can('Update:PlatformAuditLog');
    }

    public function delete(AuthUser $authUser, PlatformAuditLog $platformAuditLog): bool
    {
        return $authUser->can('Delete:PlatformAuditLog');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:PlatformAuditLog');
    }

    public function restore(AuthUser $authUser, PlatformAuditLog $platformAuditLog): bool
    {
        return $authUser->can('Restore:PlatformAuditLog');
    }

    public function forceDelete(AuthUser $authUser, PlatformAuditLog $platformAuditLog): bool
    {
        return $authUser->can('ForceDelete:PlatformAuditLog');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PlatformAuditLog');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PlatformAuditLog');
    }

    public function replicate(AuthUser $authUser, PlatformAuditLog $platformAuditLog): bool
    {
        return $authUser->can('Replicate:PlatformAuditLog');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PlatformAuditLog');
    }
}
