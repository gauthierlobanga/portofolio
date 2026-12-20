<?php

use App\Filament\Pages\ManageAppSettings;
use App\Models\Role;
use App\Models\User;
use App\Settings\SettingApp;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Nnjeim\World\Models\Country;

function seedManageAppSettingsPhoneCountries(): void
{
    Country::query()->create([
        'iso2' => 'CD',
        'name' => 'Congo (The Democratic Republic of the)',
        'status' => 1,
        'phone_code' => '243',
        'iso3' => 'COD',
        'region' => 'Africa',
        'subregion' => 'Middle Africa',
    ]);

    Country::query()->create([
        'iso2' => 'FR',
        'name' => 'France',
        'status' => 1,
        'phone_code' => '33',
        'iso3' => 'FRA',
        'region' => 'Europe',
        'subregion' => 'Western Europe',
    ]);
}

it('saves a DRC phone number selected in the admin settings form', function (): void {
    seedManageAppSettingsPhoneCountries();

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));

    Livewire::actingAs($admin)
        ->test(ManageAppSettings::class)
        ->set('data.name', 'Gaudev')
        ->set('data.address', '')
        ->set('data.phone', '990 255 901')
        ->set('data.phone_country', 'CD')
        ->set('data.email', 'contact@gaudev.test')
        ->call('save')
        ->assertHasNoErrors();

    expect(app(SettingApp::class)->refresh()->phone)->toBe('+243990255901');
    expect(app(SettingApp::class)->refresh()->address)->toBe('');
});

it('rejects a DRC phone number when another country is selected in admin settings', function (): void {
    seedManageAppSettingsPhoneCountries();

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));

    Livewire::actingAs($admin)
        ->test(ManageAppSettings::class)
        ->set('data.name', 'Gaudev')
        ->set('data.address', 'Matadi')
        ->set('data.email', 'contact@gaudev.test')
        ->set('data.phone', '+243990255901')
        ->set('data.phone_country', 'FR')
        ->call('save')
        ->assertHasErrors('data.phone');
});

it('saves whether the Filament language switcher is enabled', function (): void {
    seedManageAppSettingsPhoneCountries();

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));

    Livewire::actingAs($admin)
        ->test(ManageAppSettings::class)
        ->set('data.name', 'Gaudev')
        ->set('data.address', 'Matadi')
        ->set('data.phone', '990 255 901')
        ->set('data.phone_country', 'CD')
        ->set('data.email', 'contact@gaudev.test')
        ->set('data.filament_language_switcher_enabled', false)
        ->call('save')
        ->assertHasNoErrors();

    expect(app(SettingApp::class)->refresh()->filament_language_switcher_enabled)->toBeFalse();
});

it('persists language switcher changes immediately for all administrators', function (): void {
    seedManageAppSettingsPhoneCountries();

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));

    $settings = app(SettingApp::class);
    $settings->filament_language_switcher_enabled = true;
    $settings->save();

    $component = Livewire::actingAs($admin)
        ->test(ManageAppSettings::class)
        ->assertSet('data.filament_language_switcher_enabled', true);

    $component
        ->set('data.filament_language_switcher_enabled', false)
        ->assertHasNoErrors()
        ->assertNotified();

    expect(app(SettingApp::class)->refresh()->filament_language_switcher_enabled)->toBeFalse();

    $component
        ->set('data.filament_language_switcher_enabled', true)
        ->assertHasNoErrors()
        ->assertNotified();

    expect(app(SettingApp::class)->refresh()->filament_language_switcher_enabled)->toBeTrue();
});

it('shows or hides the language switcher across Filament and the site from the global setting', function (): void {
    Filament::setCurrentPanel('admin');

    $admin = User::factory()->create([
        'email_verified_at' => now(),
    ]);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));

    $settings = app(SettingApp::class);
    $settings->filament_language_switcher_enabled = false;
    $settings->save();

    expect(view('components.language-switcher')->render())->toBe('');

    $this->actingAs($admin)
        ->withoutVite()
        ->get('/admin/project-rubrics')
        ->assertOk()
        ->assertDontSee('name="locale" value="en"', false);

    $settings->filament_language_switcher_enabled = true;
    $settings->save();

    expect(view('components.language-switcher')->render())->toContain('name="locale" value="en"');

    $this->actingAs($admin)
        ->withoutVite()
        ->get('/admin/project-rubrics')
        ->assertOk()
        ->assertSee('name="locale" value="en"', false);
});
