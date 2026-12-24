<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\LearningQuestionBank;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class LearningQuestionBankPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:LearningQuestionBank');
    }

    public function view(AuthUser $authUser, LearningQuestionBank $learningQuestionBank): bool
    {
        return $authUser->can('View:LearningQuestionBank');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:LearningQuestionBank');
    }

    public function update(AuthUser $authUser, LearningQuestionBank $learningQuestionBank): bool
    {
        return $authUser->can('Update:LearningQuestionBank');
    }

    public function delete(AuthUser $authUser, LearningQuestionBank $learningQuestionBank): bool
    {
        return $authUser->can('Delete:LearningQuestionBank');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:LearningQuestionBank');
    }

    public function restore(AuthUser $authUser, LearningQuestionBank $learningQuestionBank): bool
    {
        return $authUser->can('Restore:LearningQuestionBank');
    }

    public function forceDelete(AuthUser $authUser, LearningQuestionBank $learningQuestionBank): bool
    {
        return $authUser->can('ForceDelete:LearningQuestionBank');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:LearningQuestionBank');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:LearningQuestionBank');
    }

    public function replicate(AuthUser $authUser, LearningQuestionBank $learningQuestionBank): bool
    {
        return $authUser->can('Replicate:LearningQuestionBank');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:LearningQuestionBank');
    }
}
