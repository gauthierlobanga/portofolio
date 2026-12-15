<?php

use App\Filament\Pages\ManageAppSettings;
use App\Models\Role;
use App\Models\User;
use App\Settings\SettingApp;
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
        ->set('data.address', 'Matadi')
        ->set('data.phone', '990 255 901')
        ->set('data.phone_country', 'CD')
        ->set('data.email', 'contact@gaudev.test')
        ->call('save')
        ->assertHasNoErrors();

    expect(app(SettingApp::class)->refresh()->phone)->toBe('+243990255901');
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
