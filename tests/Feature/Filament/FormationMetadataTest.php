<?php

use App\Filament\Resources\Formations\Pages\EditFormation;
use App\Models\Formation;
use App\Models\Role;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

it('saves nested formation metadata from the key-value editor without flattening it', function (): void {
    Filament::setCurrentPanel('admin');

    $metadata = [
        'prix' => 99,
        'tags' => ['bases-de-donnees', 'projet pratique', 'évaluation'],
        'format' => 'Distanciel',
        'certification' => true,
    ];
    $formation = Formation::factory()->create([
        'meta' => $metadata,
        'start_date' => now()->addDays(10)->toDateString(),
        'end_date' => now()->addDays(20)->toDateString(),
    ]);
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));

    Livewire::actingAs($admin)
        ->test(EditFormation::class, ['record' => $formation->getKey()])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($formation->refresh()->meta)->toBe($metadata);
});

it('parses valid JSON arrays entered as formation metadata values', function (): void {
    Filament::setCurrentPanel('admin');

    $formation = Formation::factory()->create([
        'meta' => ['tags' => ['ancien']],
        'start_date' => now()->addDays(10)->toDateString(),
        'end_date' => now()->addDays(20)->toDateString(),
    ]);
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));

    Livewire::actingAs($admin)
        ->test(EditFormation::class, ['record' => $formation->getKey()])
        ->fillForm(['meta' => ['tags' => '["mysql", "optimisation"]']])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($formation->refresh()->meta['tags'])->toBe(['mysql', 'optimisation']);
});
