<?php

namespace App\Actions\Formations;

use App\Models\User;
use App\Models\UserProjectSubmission;
use App\Notifications\ProjectSubmissionReceived;
use App\Settings\SettingApp;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

final class NotifyFormationTeamOfProjectSubmission
{
    public function __invoke(UserProjectSubmission $submission): void
    {
        $submission->loadMissing(['project.module.formation.user', 'user']);

        $teamUsers = User::query()
            ->where('is_active', true)
            ->whereNotNull('email_verified_at')
            ->whereHas('roles', fn ($query) => $query->whereIn('name', ['super_admin', 'admin', 'Manager']))
            ->get()
            ->keyBy(fn (User $user): string => (string) $user->getKey());

        $formation = $submission->project?->module?->formation;
        $formationOwner = $formation?->user;

        if ($formationOwner?->is_active
            && $formationOwner->hasAnyRole(['super_admin', 'admin', 'Manager', 'trainer', 'formateur'])) {
            $teamUsers->put((string) $formationOwner->getKey(), $formationOwner);
        }

        foreach ($teamUsers as $teamUser) {
            try {
                $teamUser->notify(new ProjectSubmissionReceived($submission));
            } catch (Throwable $exception) {
                Log::warning('La remise a été enregistrée, mais une alerte de projet n’a pas pu être envoyée.', [
                    'submission_id' => $submission->getKey(),
                    'recipient_id' => $teamUser->getKey(),
                    'exception' => $exception::class,
                ]);
            }
        }

        try {
            $adminEmail = app(SettingApp::class)->email;

            if (filled($adminEmail)
                && ! $teamUsers->contains(fn (User $user): bool => strcasecmp($user->email, $adminEmail) === 0)) {
                Notification::route('mail', $adminEmail)->notify(new ProjectSubmissionReceived($submission));
            }
        } catch (Throwable $exception) {
            Log::warning('L’e-mail administrateur de remise de projet n’a pas pu être envoyé.', [
                'submission_id' => $submission->getKey(),
                'exception' => $exception::class,
            ]);
        }
    }
}
