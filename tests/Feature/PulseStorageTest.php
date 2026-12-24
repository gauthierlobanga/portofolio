<?php

use App\Models\Role;
use App\Models\User;
use App\Support\MySqlCompatiblePulseDatabaseStorage;
use Illuminate\Support\Facades\DB;
use Laravel\Pulse\Contracts\Storage as PulseStorage;
use Laravel\Pulse\Entry;
use Laravel\Pulse\Value;

it('stores Pulse key hashes using the storage driver', function (): void {
    $storage = app(PulseStorage::class);

    expect($storage)->toBeInstanceOf(MySqlCompatiblePulseDatabaseStorage::class);

    $storage->store(collect([
        (new Entry(now()->timestamp, 'request', 'home', 1))->count(),
        new Value(now()->timestamp, 'cache', 'portfolio-index', 'built'),
    ]));

    $expectedHash = md5('home');

    expect(DB::table('pulse_entries')->where('type', 'request')->value('key_hash'))->toBe($expectedHash)
        ->and(DB::table('pulse_aggregates')->where('type', 'request')->value('key_hash'))->toBe($expectedHash)
        ->and(DB::table('pulse_values')->where('type', 'cache')->value('key_hash'))->toBe(md5('portfolio-index'));
});

it('restricts the Pulse dashboard to active super administrators', function (): void {
    $this->get('/pulse')->assertForbidden();

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/pulse')
        ->assertForbidden();

    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));

    $this->actingAs($admin)
        ->get('/pulse')
        ->assertOk()
        ->assertSee('Retour au tableau de bord Filament')
        ->assertSee(route('filament.admin.pages.admin-dashboard'), false);

    $admin->forceFill(['is_active' => false])->save();

    $this->get('/pulse')->assertForbidden();
});
