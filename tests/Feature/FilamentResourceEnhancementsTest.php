<?php

use App\Filament\Resources\AnnouncementRegistrations\Pages\ManageAnnouncementRegistrations;
use App\Filament\Resources\AnnouncementRegistrations\Widgets\AnnouncementRegistrationStatsWidget;
use App\Filament\Resources\CampusAcademicSessions\CampusAcademicSessionResource;
use App\Filament\Resources\CampusAcademicSessions\RelationManagers\AttendanceRelationManager;
use App\Filament\Resources\FormationRegistrations\Widgets\FormationStatsWidget;
use App\Filament\Resources\NewsletterCampaigns\NewsletterCampaignResource;
use App\Filament\Resources\NewsletterCampaigns\RelationManagers\EnvoisRelationManager;
use App\Filament\Resources\PaymentCoupons\Pages\ListPaymentCoupons;
use App\Filament\Resources\RewardCatalogItems\Pages\CreateRewardCatalogItem;
use App\Filament\Resources\RewardCatalogItems\Pages\ListRewardCatalogItems;
use App\Filament\Resources\RewardCatalogItems\RelationManagers\RedemptionsRelationManager;
use App\Filament\Resources\RewardCatalogItems\RewardCatalogItemResource;
use App\Filament\Resources\RewardRedemptions\Pages\ListRewardRedemptions;
use App\Filament\Resources\UserSubscriptions\Pages\ListUserSubscriptions;
use App\Models\AnnouncementRegistration;
use App\Models\Formation;
use App\Models\FormationRegistration;
use App\Models\Permission;
use App\Models\RewardCatalogItem;
use App\Models\Role;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

it('shows actionable formation registration statistics', function (): void {
    Filament::setCurrentPanel('admin');
    $admin = User::factory()->create(['is_active' => true]);

    FormationRegistration::factory()->create([
        'payment_status' => FormationRegistration::PAYMENT_PENDING,
        'attendance_status' => FormationRegistration::ATTENDANCE_ATTENDED,
    ]);
    FormationRegistration::factory()->create();

    Livewire::actingAs($admin)
        ->test(FormationStatsWidget::class)
        ->assertSee('Inscriptions')
        ->assertSee('À traiter')
        ->assertSee('Paiements en attente')
        ->assertSee('Présences confirmées')
        ->assertSee('2');
});

it('shows actionable announcement registration statistics', function (): void {
    Filament::setCurrentPanel('admin');
    $admin = User::factory()->create(['is_active' => true]);

    AnnouncementRegistration::factory()->create();
    AnnouncementRegistration::factory()->paid()->create([
        'attendance_status' => AnnouncementRegistration::ATTENDANCE_ATTENDED,
    ]);

    Livewire::actingAs($admin)
        ->test(AnnouncementRegistrationStatsWidget::class)
        ->assertSee('Inscriptions')
        ->assertSee('Paiements à confirmer')
        ->assertSee('Paiements reçus')
        ->assertSee('Présents')
        ->assertSee('2');
});

it('renders the reward redemption queue and the new resource workflows', function (): void {
    Filament::setCurrentPanel('admin');
    $admin = User::factory()->create(['is_active' => true]);
    $superAdmin = Role::findOrCreate('super_admin', 'web');
    $superAdmin->givePermissionTo(
        Permission::findOrCreate('ViewAny:RewardRedemption', 'web'),
        Permission::findOrCreate('ViewAny:PaymentCoupon', 'web'),
        Permission::findOrCreate('ViewAny:RewardCatalogItem', 'web'),
        Permission::findOrCreate('ViewAny:UserSubscription', 'web'),
        Permission::findOrCreate('ViewAny:AnnouncementRegistration', 'web'),
    );
    $admin->assignRole($superAdmin);

    Livewire::actingAs($admin)
        ->test(ListRewardRedemptions::class)
        ->assertStatus(200)
        ->assertSee('À traiter')
        ->assertSee('Accordées');

    foreach ([
        [ListPaymentCoupons::class, 'Activés'],
        [ListRewardCatalogItems::class, 'Disponibles'],
        [ListUserSubscriptions::class, 'À vérifier'],
        [ManageAnnouncementRegistrations::class, 'Paiement à confirmer'],
    ] as [$page, $tabLabel]) {
        Livewire::actingAs($admin)
            ->test($page)
            ->assertStatus(200)
            ->assertSee($tabLabel);
    }
});

it('clears incompatible fields when a reward type changes', function (): void {
    Filament::setCurrentPanel('admin');
    $admin = User::factory()->create(['is_active' => true]);
    $superAdmin = Role::findOrCreate('super_admin', 'web');
    $superAdmin->givePermissionTo(Permission::findOrCreate('Create:RewardCatalogItem', 'web'));
    $admin->assignRole($superAdmin);

    $formation = Formation::factory()->create();

    Livewire::actingAs($admin)
        ->test(CreateRewardCatalogItem::class)
        ->set('data.reward_type', RewardCatalogItem::TYPE_FORMATION_ACCESS)
        ->set('data.formation_id', $formation->getKey())
        ->set('data.discount_percent', 25)
        ->set('data.reward_type', RewardCatalogItem::TYPE_MODULE_ACCESS)
        ->assertFormSet([
            'formation_id' => null,
            'formation_module_id' => null,
            'discount_percent' => null,
            'subscription_days' => null,
        ]);
});

it('registers relation managers for child records in the relevant groups', function (): void {
    expect(RewardCatalogItemResource::getRelations())
        ->toContain(RedemptionsRelationManager::class);
    expect(CampusAcademicSessionResource::getRelations())
        ->toContain(AttendanceRelationManager::class);
    expect(NewsletterCampaignResource::getRelations())
        ->toContain(EnvoisRelationManager::class);
});
