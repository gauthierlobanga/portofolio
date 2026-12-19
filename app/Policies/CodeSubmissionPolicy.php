<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CodeSubmission;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class CodeSubmissionPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CodeSubmission');
    }

    public function view(AuthUser $authUser, CodeSubmission $codeSubmission): bool
    {
        return $authUser->can('View:CodeSubmission');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CodeSubmission');
    }

    public function update(AuthUser $authUser, CodeSubmission $codeSubmission): bool
    {
        return $authUser->can('Update:CodeSubmission');
    }

    public function delete(AuthUser $authUser, CodeSubmission $codeSubmission): bool
    {
        return $authUser->can('Delete:CodeSubmission');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CodeSubmission');
    }

    public function restore(AuthUser $authUser, CodeSubmission $codeSubmission): bool
    {
        return $authUser->can('Restore:CodeSubmission');
    }

    public function forceDelete(AuthUser $authUser, CodeSubmission $codeSubmission): bool
    {
        return $authUser->can('ForceDelete:CodeSubmission');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CodeSubmission');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CodeSubmission');
    }

    public function replicate(AuthUser $authUser, CodeSubmission $codeSubmission): bool
    {
        return $authUser->can('Replicate:CodeSubmission');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CodeSubmission');
    }
}
