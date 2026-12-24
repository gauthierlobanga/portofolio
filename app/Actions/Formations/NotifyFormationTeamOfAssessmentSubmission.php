<?php

namespace App\Actions\Formations;

use App\Models\User;
use App\Models\UserAssessmentAttempt;
use App\Notifications\AssessmentAttemptSubmitted;
use App\Settings\SettingApp;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

final class NotifyFormationTeamOfAssessmentSubmission
{
    public function __invoke(UserAssessmentAttempt $attempt): void
    {
        $attempt->loadMissing(['user', 'assessment.module.formation.user', 'assessment.formation.user']);
        $formation = $attempt->assessment->module?->formation ?? $attempt->assessment->formation;

        $teamUsers = User::query()
            ->where('is_active', true)
            ->whereNotNull('email_verified_at')
            ->whereHas('roles', fn ($query) => $query->whereIn('name', ['super_admin', 'admin', 'Manager']))
            ->get()
            ->keyBy(fn (User $user): string => (string) $user->getKey());

        $trainer = $formation?->user;

        if ($trainer?->is_active
            && $trainer->hasAnyRole(['trainer', 'formateur', 'super_admin', 'admin', 'Manager'])) {
            $teamUsers->put((string) $trainer->getKey(), $trainer);
        }

        foreach ($teamUsers as $teamUser) {
            try {
                $teamUser->notify(new AssessmentAttemptSubmitted($attempt));
            } catch (Throwable $exception) {
                Log::warning('La tentative a été enregistrée, mais une alerte d’évaluation n’a pas pu être envoyée.', [
                    'attempt_id' => $attempt->getKey(),
                    'recipient_id' => $teamUser->getKey(),
                    'exception' => $exception::class,
                ]);
            }
        }

        try {
            $adminEmail = app(SettingApp::class)->email;

            if (filled($adminEmail)
                && ! $teamUsers->contains(fn (User $user): bool => strcasecmp($user->email, $adminEmail) === 0)) {
                Notification::route('mail', $adminEmail)->notify(new AssessmentAttemptSubmitted($attempt));
            }
        } catch (Throwable $exception) {
            Log::warning('L’e-mail administrateur de soumission d’évaluation n’a pas pu être envoyé.', [
                'attempt_id' => $attempt->getKey(),
                'exception' => $exception::class,
            ]);
        }
    }
}
