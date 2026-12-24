<?php

use App\Models\Role;
use App\Models\User;

it('renders email previews without mass-assigning preview timestamps', function (): void {
    $administrator = User::factory()->create(['is_active' => true]);
    $administrator->assignRole(Role::findOrCreate('super_admin', 'web'));

    $this->actingAs($administrator)
        ->get('/admin/email-templates')
        ->assertOk();

    expect(User::query()->count())->toBe(1);
});
