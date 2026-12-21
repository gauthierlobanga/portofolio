<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class CreateAdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = mb_strtolower(trim((string) config('services.bootstrap_admin.email')));
        $password = (string) config('services.bootstrap_admin.password');

        if ($email === '' && $password === '') {
            $this->command?->warn('Compte administrateur non créé : configurez GAUDEV_ADMIN_EMAIL et GAUDEV_ADMIN_PASSWORD pour le bootstrap initial.');

            return;
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($password) < 16) {
            throw new RuntimeException('Configurez un e-mail administrateur valide et un mot de passe de bootstrap d’au moins 16 caractères.');
        }

        $user = User::query()->firstOrNew(['email' => $email]);
        $isNewUser = ! $user->exists;

        if ($isNewUser) {
            $user->forceFill([
                'name' => trim((string) config('services.bootstrap_admin.name')) ?: 'Administrateur GauDev',
                'email_verified_at' => now(),
                'is_active' => true,
                'password' => Hash::make($password),
            ])->save();
        } elseif (! $user->is_active || ! $user->hasVerifiedEmail()) {
            throw new RuntimeException('Le compte administrateur configuré existe mais est inactif ou non vérifié. Réactivez-le et vérifiez son e-mail explicitement avant de relancer le seeder.');
        }

        if (! $user->hasRole('super_admin')) {
            Artisan::call('shield:generate', [
                '--all' => true,
                '--option' => 'policies_and_permissions',
                '--panel' => 'admin',
                '--no-interaction' => true,
            ]);

            Artisan::call('shield:super-admin', [
                '--user' => $user->getKey(),
                '--panel' => 'admin',
                '--no-interaction' => true,
            ]);
        }
    }
}
