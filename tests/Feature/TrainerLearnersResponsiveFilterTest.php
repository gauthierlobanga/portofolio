<?php

use App\Models\Role;
use App\Models\User;
use Livewire\Livewire;

it('renders the formation filter as a responsive FluxUI dropdown on the trainer learner page', function (): void {
    $trainer = User::factory()->create(['is_active' => true]);
    $trainer->assignRole(Role::findOrCreate('trainer', 'web'));

    Livewire::actingAs($trainer)
        ->test('pages::trainer-learners')
        ->assertSee('Toutes les formations')
        ->assertSee('data-flux-dropdown', false)
        ->assertSee('data-flux-menu-radio-group', false)
        ->assertSee('wire:model.live="formationFilter"', false);
});
