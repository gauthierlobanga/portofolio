<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PostRevision;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class PostRevisionPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PostRevision');
    }

    public function view(AuthUser $authUser, PostRevision $postRevision): bool
    {
        return $authUser->can('View:PostRevision');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PostRevision');
    }

    public function update(AuthUser $authUser, PostRevision $postRevision): bool
    {
        return $authUser->can('Update:PostRevision');
    }

    public function delete(AuthUser $authUser, PostRevision $postRevision): bool
    {
        return $authUser->can('Delete:PostRevision');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:PostRevision');
    }

    public function restore(AuthUser $authUser, PostRevision $postRevision): bool
    {
        return $authUser->can('Restore:PostRevision');
    }

    public function forceDelete(AuthUser $authUser, PostRevision $postRevision): bool
    {
        return $authUser->can('ForceDelete:PostRevision');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PostRevision');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PostRevision');
    }

    public function replicate(AuthUser $authUser, PostRevision $postRevision): bool
    {
        return $authUser->can('Replicate:PostRevision');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PostRevision');
    }
}
