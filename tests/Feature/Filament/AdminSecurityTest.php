<?php

use App\Models\Role;
use App\Models\User;

test('filament logout accepts its post request and signs out the admin', function () {
    $admin = User::factory()->create([
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));

    $response = $this->actingAs($admin)->post(route('filament.admin.auth.logout'));

    $response->assertRedirect();
    $this->assertGuest();
});
