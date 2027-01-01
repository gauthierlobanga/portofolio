<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\CreateAdminUserSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Artisan;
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

it('stops a complete seed before running dependent seeders when no admin can be bootstrapped', function (): void {
    config([
        'services.bootstrap_admin.email' => null,
        'services.bootstrap_admin.password' => null,
    ]);

    expect(fn () => app(DatabaseSeeder::class)->run())
        ->toThrow(RuntimeException::class, 'Configurez GAUDEV_ADMIN_EMAIL et GAUDEV_ADMIN_PASSWORD');

    expect(User::query()->count())->toBe(0);
});

it('generates Shield permissions without rewriting policy source files during admin bootstrap', function (): void {
    config([
        'services.bootstrap_admin.name' => 'Bootstrap Admin',
        'services.bootstrap_admin.email' => 'bootstrap@example.test',
        'services.bootstrap_admin.password' => 'A-Strong-Admin-Passphrase-2027',
    ]);

    Artisan::shouldReceive('call')
        ->once()
        ->with('shield:generate', [
            '--all' => true,
            '--option' => 'permissions',
            '--panel' => 'admin',
            '--no-interaction' => true,
        ])
        ->andReturn(0);

    Artisan::shouldReceive('call')
        ->once()
        ->withArgs(fn (string $command, array $options): bool => $command === 'shield:super-admin'
            && $options['--panel'] === 'admin'
            && $options['--no-interaction'] === true)
        ->andReturn(0);

    app(CreateAdminUserSeeder::class)->run();

    $user = User::query()->where('email', 'bootstrap@example.test')->firstOrFail();

    expect($user->is_active)->toBeTrue()
        ->and($user->hasVerifiedEmail())->toBeTrue()
        ->and(Hash::check('A-Strong-Admin-Passphrase-2027', $user->password))->toBeTrue();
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
