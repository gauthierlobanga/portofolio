<?php

namespace App\Http\Controllers\Formations;

use App\Actions\Formations\ReviewProjectSubmission;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserProjectSubmission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewUserProjectSubmissionController extends Controller
{
    public function __invoke(
        Request $request,
        UserProjectSubmission $submission,
        ReviewProjectSubmission $reviewProjectSubmission,
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $submission->loadMissing('project.module.formation');
        $this->authorizeSubmission($user, $submission);

        $decision = $request->input('action');
        $rules = [
            'action' => ['required', 'in:publish,draft,request_correction'],
            'grade' => ['nullable', 'numeric', 'min:0', 'max:'.$submission->project->points],
            'feedback' => ['nullable', 'string', 'max:5000'],
        ];

        if ($decision === 'publish') {
            array_unshift($rules['grade'], 'required');
            array_unshift($rules['feedback'], 'required');
        } elseif ($decision === 'request_correction') {
            array_unshift($rules['feedback'], 'required');
        }

        $validated = $request->validate($rules);

        if ($validated['action'] === 'draft') {
            DB::transaction(function () use ($submission, $user, $validated): void {
                $lockedSubmission = UserProjectSubmission::query()
                    ->with('project.module.formation')
                    ->lockForUpdate()
                    ->findOrFail($submission->getKey());

                $this->authorizeSubmission($user, $lockedSubmission);

                if ($lockedSubmission->status !== UserProjectSubmission::STATUS_SUBMITTED) {
                    throw ValidationException::withMessages([
                        'feedback' => 'Cette remise a déjà été corrigée par un autre formateur.',
                    ]);
                }

                $lockedSubmission->grade = filled($validated['grade'] ?? null) ? (string) $validated['grade'] : null;
                $lockedSubmission->feedback = filled($validated['feedback'] ?? null) ? trim((string) $validated['feedback']) : null;
                $lockedSubmission->save();
            });

            return redirect()
                ->route('trainer.submissions.review', $submission)
                ->with('status', __('Brouillon enregistré.'));
        }

        $status = $validated['action'] === 'publish'
            ? UserProjectSubmission::STATUS_GRADED
            : UserProjectSubmission::STATUS_REJECTED;

        $reviewProjectSubmission(
            $submission,
            $user,
            $status,
            $status === UserProjectSubmission::STATUS_GRADED ? (string) $validated['grade'] : null,
            trim((string) $validated['feedback']),
        );

        $message = $status === UserProjectSubmission::STATUS_GRADED
            ? __('Correction publiée. L’apprenant peut maintenant consulter sa note et votre retour.')
            : __('La demande de reprise a été envoyée à l’apprenant.');

        return redirect()
            ->route('trainer.submissions.review', $submission)
            ->with('status', $message);
    }

    private function authorizeSubmission(User $user, UserProjectSubmission $submission): void
    {
        $formation = $submission->project?->module?->formation;
        abort_unless($formation !== null, 404);

        $canManageAllSubmissions = $user->hasAnyRole(['super_admin', 'admin', 'Manager']);
        $isAssignedTrainer = $user->hasAnyRole(['trainer', 'formateur'])
            && (string) $formation->user_id === (string) $user->getKey();

        abort_unless($canManageAllSubmissions || $isAssignedTrainer, 403);
    }
}
