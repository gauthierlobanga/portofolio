<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\CreateAdminUserSeeder;
use Illuminate\Support\Facades\Hash;

it('does not create an administrator when bootstrap credentials are absent', function (): void {
    config([
        'services.bootstrap_admin.name' => null,
        'services.bootstrap_admin.email' => null,
        'services.bootstrap_admin.password' => null,
    ]);

    $this->seed(CreateAdminUserSeeder::class);

    expect(User::query()->count())->toBe(0);
});

it('never changes the password of an existing bootstrap administrator', function (): void {
    $password = 'Existing-Admin-Passphrase-2026';
    $user = User::factory()->create([
        'email' => 'admin@example.test',
        'password' => $password,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $user->assignRole(Role::findOrCreate('super_admin', 'web'));

    config([
        'services.bootstrap_admin.name' => 'A different name',
        'services.bootstrap_admin.email' => $user->email,
        'services.bootstrap_admin.password' => 'New-Admin-Passphrase-2026',
    ]);

    $this->seed(CreateAdminUserSeeder::class);

    expect(Hash::check($password, $user->fresh()->password))->toBeTrue()
        ->and($user->fresh()->name)->not->toBe('A different name');
});
