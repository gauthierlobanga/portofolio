<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AssessmentOption;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class AssessmentOptionPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:AssessmentOption');
    }

    public function view(AuthUser $authUser, AssessmentOption $assessmentOption): bool
    {
        return $authUser->can('View:AssessmentOption');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:AssessmentOption');
    }

    public function update(AuthUser $authUser, AssessmentOption $assessmentOption): bool
    {
        return $authUser->can('Update:AssessmentOption');
    }

    public function delete(AuthUser $authUser, AssessmentOption $assessmentOption): bool
    {
        return $authUser->can('Delete:AssessmentOption');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:AssessmentOption');
    }

    public function restore(AuthUser $authUser, AssessmentOption $assessmentOption): bool
    {
        return $authUser->can('Restore:AssessmentOption');
    }

    public function forceDelete(AuthUser $authUser, AssessmentOption $assessmentOption): bool
    {
        return $authUser->can('ForceDelete:AssessmentOption');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:AssessmentOption');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:AssessmentOption');
    }

    public function replicate(AuthUser $authUser, AssessmentOption $assessmentOption): bool
    {
        return $authUser->can('Replicate:AssessmentOption');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:AssessmentOption');
    }
}
