<?php

use App\Models\Role;
use App\Models\User;

test('guests are redirected to login when requesting platform documentation', function () {
    $this->get(route('admin.documentation'))
        ->assertRedirect(route('login'));
});

test('users without the super admin role cannot view platform documentation', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.documentation'))
        ->assertRedirect('/dashboard');
});

test('super admins can view the complete private platform documentation', function () {
    $superAdmin = User::factory()->create(['is_active' => true]);
    $superAdmin->assignRole(Role::findOrCreate('super_admin', 'web'));

    $response = $this->actingAs($superAdmin)
        ->get(route('admin.documentation'))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/html; charset=UTF-8')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('<title>Documentation GauDev</title>', false)
        ->assertSee('Campus et LMS', false)
        ->assertSee('Serveur Hostinger', false);

    expect($response->headers->get('Cache-Control'))
        ->toContain('private')
        ->toContain('no-store')
        ->toContain('max-age=0');

    expect($response->getContent())
        ->toContain('Animations interactives des héros')
        ->toContain('Trame')
        ->toContain('Constellation')
        ->toContain('Ondes');

    $this->get('/admin')
        ->assertOk()
        ->assertSee('Documentation de la plateforme');
});
