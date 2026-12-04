<?php

namespace App\Actions\Formations;

use App\Models\FormationRegistration;
use App\Models\User;
use App\Notifications\FormationRegistrationAdminAlert;
use App\Settings\SettingApp;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

class NotifyFormationTeamOfRegistration
{
    public function __invoke(FormationRegistration $registration): void
    {
        $registration->loadMissing(['formation.user', 'user']);

        $teamUsers = User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query->whereIn('name', ['super_admin', 'admin', 'Manager', 'trainer', 'formateur']))
            ->get()
            ->keyBy(fn (User $user): string => (string) $user->getKey());

        $trainer = $registration->formation?->user;

        if ($trainer?->is_active) {
            $teamUsers->put((string) $trainer->getKey(), $trainer);
        }

        if ($teamUsers->isNotEmpty()) {
            try {
                Notification::send($teamUsers, new FormationRegistrationAdminAlert($registration));
            } catch (Throwable $exception) {
                Log::warning('Les alertes d’inscription destinées à l’équipe n’ont pas pu être planifiées.', [
                    'registration_id' => $registration->getKey(),
                    'exception' => $exception::class,
                ]);
            }
        }

        try {
            $adminEmail = app(SettingApp::class)->email;

            if (filled($adminEmail) && ! $teamUsers->contains(fn (User $teamUser): bool => strcasecmp($teamUser->email, $adminEmail) === 0)) {
                Notification::route('mail', $adminEmail)->notify(new FormationRegistrationAdminAlert($registration));
            }
        } catch (Throwable $exception) {
            Log::warning('L’alerte d’inscription destinée à l’adresse administrateur n’a pas pu être planifiée.', [
                'registration_id' => $registration->getKey(),
                'exception' => $exception::class,
            ]);
        }
    }
}
