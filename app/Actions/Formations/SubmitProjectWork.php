<?php

namespace App\Actions\Formations;

use App\Models\ModuleProject;
use App\Models\User;
use App\Models\UserProjectSubmission;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmitProjectWork
{
    public function __invoke(
        ModuleProject $project,
        User $user,
        ?string $submissionUrl,
        ?string $sourceCode = null,
        ?string $notes = null,
    ): UserProjectSubmission {
        return DB::transaction(function () use ($project, $user, $submissionUrl, $sourceCode, $notes): UserProjectSubmission {
            $project = ModuleProject::query()
                ->with(['module.prerequisiteModule', 'module.formation'])
                ->lockForUpdate()
                ->findOrFail($project->getKey());

            $module = $project->module;
            $formation = $module?->formation;

            if (! $user->hasVerifiedEmail()
                || ! $module
                || ! $module->is_active
                || ! $formation?->is_active
                || ! $formation->published_at?->isPast()
                || ! $formation->canAccessModuleContent($module, $user)
                || ! $module->prerequisitesSatisfiedFor((string) $user->getKey())) {
                throw new AuthorizationException;
            }

            $submission = UserProjectSubmission::query()
                ->where('user_id', $user->getKey())
                ->where('module_project_id', $project->getKey())
                ->lockForUpdate()
                ->first();

            if ($submission && in_array($submission->status, [
                UserProjectSubmission::STATUS_SUBMITTED,
                UserProjectSubmission::STATUS_GRADED,
            ], true)) {
                throw ValidationException::withMessages([
                    'submissionUrl' => 'Ce projet a déjà été envoyé. Attendez le retour du formateur avant une nouvelle remise.',
                ]);
            }

            $submittedAt = now();
            $attemptNumber = ($submission?->attempt_number ?? 0) + 1;
            $submission ??= new UserProjectSubmission([
                'user_id' => $user->getKey(),
                'module_project_id' => $project->getKey(),
            ]);
            $submission->fill([
                'submission_url' => $submissionUrl,
                'source_code' => $sourceCode,
                'notes' => $notes,
                'status' => UserProjectSubmission::STATUS_SUBMITTED,
                'attempt_number' => $attemptNumber,
                'grade' => null,
                'feedback' => null,
                'submitted_at' => $submittedAt,
                'graded_at' => null,
            ]);
            $submission->save();

            $submission->versions()->create([
                'attempt_number' => $attemptNumber,
                'submission_url' => $submissionUrl,
                'source_code' => $sourceCode,
                'notes' => $notes,
                'submitted_at' => $submittedAt,
            ]);

            return $submission;
        }, attempts: 3);
    }
}
