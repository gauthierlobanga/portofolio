<?php

use App\Filament\Resources\LearningPeerReviews\Pages\ListLearningPeerReviews;
use App\Filament\Resources\PaymentTransactions\Pages\ListPaymentTransactions;
use App\Models\PaymentTransaction;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Str;
use Livewire\Livewire;

it('shows readable payment target types and loads peer review relations', function (): void {
    Filament::setCurrentPanel('admin');
    $admin = User::factory()->create(['is_active' => true]);
    $superAdmin = Role::findOrCreate('super_admin', 'web');
    $superAdmin->givePermissionTo(
        Permission::findOrCreate('ViewAny:PaymentTransaction', 'web'),
        Permission::findOrCreate('ViewAny:LearningPeerReview', 'web'),
    );
    $admin->assignRole($superAdmin);

    PaymentTransaction::query()->create([
        'user_id' => $admin->getKey(),
        'provider' => 'stripe',
        'paymentable_type' => 'App\\Models\\FormationRegistration',
        'paymentable_id' => (string) Str::uuid(),
        'currency' => 'USD',
        'amount' => 25,
        'status' => 'paid',
    ]);

    Livewire::actingAs($admin)
        ->test(ListPaymentTransactions::class)
        ->assertStatus(200)
        ->assertSee('Formation Registration');

    Livewire::actingAs($admin)
        ->test(ListLearningPeerReviews::class)
        ->assertStatus(200);
});
