<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

class CreateAdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $name = 'Gauthier Lobanga';
        $email = 'gauthierlobanga914@gmail.com';
        $user = User::query()->firstOrNew(['email' => $email]);
        $wasExisting = $user->exists;

        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'password' => $wasExisting ? $user->password : Hash::make('@GAUDEV-2026-0823336411'),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
        $user->save();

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
