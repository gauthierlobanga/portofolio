<?php

namespace App\Observers;

use App\Mail\WelcomeUser;
use App\Models\User;
use App\Notifications\AccountCreatedForTeam;
use App\Notifications\WelcomeToPlatform;
use App\Settings\SettingApp;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Throwable;

final class UserObserver
{
    public function created(User $user): void
    {
        try {
            $teamUsers = User::query()
                ->where('is_active', true)
                ->whereHas('roles', fn ($query) => $query->whereIn('name', ['super_admin', 'admin', 'trainer', 'formateur']))
                ->get();

            if ($teamUsers->isNotEmpty()) {
                Notification::send($teamUsers, new AccountCreatedForTeam($user));
            }

            $adminEmail = app(SettingApp::class)->email;

            if (filled($adminEmail) && ! $teamUsers->contains(fn (User $teamUser): bool => strcasecmp($teamUser->email, $adminEmail) === 0)) {
                Notification::route('mail', $adminEmail)->notify(new AccountCreatedForTeam($user));
            }
        } catch (Throwable $exception) {
            Log::warning('Les notifications destinées à l’équipe après une création de compte n’ont pas toutes pu être planifiées.', [
                'user_id' => $user->getKey(),
                'exception' => $exception::class,
            ]);
        }

        try {
            Mail::to($user)->queue((new WelcomeUser($user))->afterCommit());
        } catch (Throwable $exception) {
            Log::warning('L’e-mail de bienvenue n’a pas pu être planifié.', [
                'user_id' => $user->getKey(),
                'exception' => $exception::class,
            ]);
        }

        try {
            $user->notify(new WelcomeToPlatform);
        } catch (Throwable $exception) {
            Log::warning('La notification de bienvenue n’a pas pu être planifiée.', [
                'user_id' => $user->getKey(),
                'exception' => $exception::class,
            ]);
        }
    }
}
