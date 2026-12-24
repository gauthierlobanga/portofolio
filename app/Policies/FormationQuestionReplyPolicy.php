<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\FormationQuestionReply;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class FormationQuestionReplyPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:FormationQuestionReply');
    }

    public function view(AuthUser $authUser, FormationQuestionReply $formationQuestionReply): bool
    {
        return $authUser->can('View:FormationQuestionReply');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:FormationQuestionReply');
    }

    public function update(AuthUser $authUser, FormationQuestionReply $formationQuestionReply): bool
    {
        return $authUser->can('Update:FormationQuestionReply');
    }

    public function delete(AuthUser $authUser, FormationQuestionReply $formationQuestionReply): bool
    {
        return $authUser->can('Delete:FormationQuestionReply');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:FormationQuestionReply');
    }

    public function restore(AuthUser $authUser, FormationQuestionReply $formationQuestionReply): bool
    {
        return $authUser->can('Restore:FormationQuestionReply');
    }

    public function forceDelete(AuthUser $authUser, FormationQuestionReply $formationQuestionReply): bool
    {
        return $authUser->can('ForceDelete:FormationQuestionReply');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:FormationQuestionReply');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:FormationQuestionReply');
    }

    public function replicate(AuthUser $authUser, FormationQuestionReply $formationQuestionReply): bool
    {
        return $authUser->can('Replicate:FormationQuestionReply');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:FormationQuestionReply');
    }
}
