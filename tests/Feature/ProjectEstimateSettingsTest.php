<?php

use App\Filament\Pages\ManageProjectEstimateSettings;
use App\Models\Role;
use App\Models\User;
use App\Services\ProjectEstimatorService;
use App\Settings\ProjectEstimateSettings;
use Filament\Facades\Filament;
use Livewire\Livewire;

it('renders the public project estimator with its Spatie settings', function (): void {
    $this->get('/travaillons-ensemble')
        ->assertOk()
        ->assertSee('Travaillons ensemble')
        ->assertSee('Application Web / SaaS sur-mesure');
});

it('restricts project estimate settings to super administrators', function (): void {
    $user = User::factory()->create(['is_active' => true]);

    $this->actingAs($user)
        ->get('/admin/estimations-projets')
        ->assertForbidden();
});

it('saves the project catalogue and applies its values to estimates', function (): void {
    Filament::setCurrentPanel('admin');
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));

    $page = Livewire::actingAs($admin)->test(ManageProjectEstimateSettings::class);
    $projects = $page->get('data.project_types');
    $firstKey = array_key_first($projects);

    $page->set("data.project_types.{$firstKey}.base_min", 3000)
        ->set('data.promotion_percent', 20)
        ->call('save')
        ->assertHasNoFormErrors();

    $settings = app(ProjectEstimateSettings::class);
    expect($settings->project_types['web_saas']['base_min'])->toBe(3000)
        ->and($settings->promotion_percent)->toBe(20)
        ->and(app(ProjectEstimatorService::class)->estimate('web_saas', 'standard')['min_usd'])->toBe(2400);
});

it('previews live project estimates with the selected cadence and options', function (): void {
    Filament::setCurrentPanel('admin');
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));

    Livewire::actingAs($admin)->test(ManageProjectEstimateSettings::class)
        ->set('data.preview_type', 'web_saas')
        ->set('data.preview_timeline', 'accelerated')
        ->set('data.preview_options', ['payments_rdc_stripe'])
        ->assertSee('3 950 à 7 700 USD')
        ->assertSee('6 semaine(s)');
});

it('rejects inverted budgets and duplicate catalogue identifiers', function (): void {
    Filament::setCurrentPanel('admin');
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));

    $page = Livewire::actingAs($admin)->test(ManageProjectEstimateSettings::class);
    $projects = $page->get('data.project_types');
    $keys = array_keys($projects);

    $page->set("data.project_types.{$keys[0]}.base_min", 9000)
        ->call('save')
        ->assertHasErrors(["data.project_types.{$keys[0]}.base_max"]);

    $page->set("data.project_types.{$keys[0]}.base_min", 2500)
        ->set("data.project_types.{$keys[1]}.key", $projects[$keys[0]]['key'])
        ->call('save')
        ->assertHasErrors(["data.project_types.{$keys[1]}.key"]);

    expect(app(ProjectEstimateSettings::class)->project_types)->toBe(ProjectEstimateSettings::PROJECT_TYPES);
});
