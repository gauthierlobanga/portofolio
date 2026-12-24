<?php

use App\Models\Role;
use App\Models\TypeDocumentLegal;
use App\Models\User;

it('renders the Filament legal document types index page without database errors', function (): void {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));

    $mandatory = TypeDocumentLegal::factory()->create([
        'code' => 'RCCM',
        'nom' => 'Registre du Commerce',
        'autorite_emettrice' => 'Guichet Unique',
        'est_obligatoire' => true,
        'forme_juridique' => 'societe_commerciale',
        'ordre' => 1,
    ]);

    $optional = TypeDocumentLegal::factory()->create([
        'code' => 'STATUTS_OPT',
        'nom' => 'Attestation Complémentaire',
        'est_obligatoire' => false,
        'forme_juridique' => 'toutes',
        'ordre' => 2,
    ]);

    expect(TypeDocumentLegal::obligatoires()->pluck('id')->all())->toBe([$mandatory->getKey()])
        ->and(TypeDocumentLegal::optionnels()->pluck('id')->all())->toBe([$optional->getKey()]);

    $this->actingAs($admin)
        ->get('/admin/type-document-legals')
        ->assertOk()
        ->assertSee('Registre du Commerce')
        ->assertSee('RCCM');
});
