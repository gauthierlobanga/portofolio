<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\LearningQuestionBankItem;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class LearningQuestionBankItemPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:LearningQuestionBankItem');
    }

    public function view(AuthUser $authUser, LearningQuestionBankItem $learningQuestionBankItem): bool
    {
        return $authUser->can('View:LearningQuestionBankItem');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:LearningQuestionBankItem');
    }

    public function update(AuthUser $authUser, LearningQuestionBankItem $learningQuestionBankItem): bool
    {
        return $authUser->can('Update:LearningQuestionBankItem');
    }

    public function delete(AuthUser $authUser, LearningQuestionBankItem $learningQuestionBankItem): bool
    {
        return $authUser->can('Delete:LearningQuestionBankItem');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:LearningQuestionBankItem');
    }

    public function restore(AuthUser $authUser, LearningQuestionBankItem $learningQuestionBankItem): bool
    {
        return $authUser->can('Restore:LearningQuestionBankItem');
    }

    public function forceDelete(AuthUser $authUser, LearningQuestionBankItem $learningQuestionBankItem): bool
    {
        return $authUser->can('ForceDelete:LearningQuestionBankItem');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:LearningQuestionBankItem');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:LearningQuestionBankItem');
    }

    public function replicate(AuthUser $authUser, LearningQuestionBankItem $learningQuestionBankItem): bool
    {
        return $authUser->can('Replicate:LearningQuestionBankItem');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:LearningQuestionBankItem');
    }
}
