<?php

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\UserResource;
use App\Models\Role;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Nnjeim\World\Models\Country;

it('creates users without requiring a telephone country when no phone is provided', function (): void {
    Filament::setCurrentPanel('admin');

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));

    Livewire::actingAs($admin)
        ->test(CreateUser::class)
        ->fillForm([
            'name' => 'New User',
            'email' => 'new-user@example.test',
            'password' => 'a-secure-password',
            'passwordConfirmation' => 'a-secure-password',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $createdUser = User::query()->where('email', 'new-user@example.test')->firstOrFail();

    $this->assertModelExists($createdUser);
    expect($createdUser->name)->toBe('New User')
        ->and($createdUser->telephone)->toBeNull();
});

it('saves user details without a phone and preserves hidden campus values', function (): void {
    Filament::setCurrentPanel('admin');

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $user = User::factory()->create([
        'telephone' => null,
        'campus_university' => 'Université de Matadi',
        'campus_status' => 'verified',
        'campus_semester_goal' => 'Réussir le semestre',
        'campus_consent_at' => '2026-12-01 10:00:00',
        'campus_verified_at' => '2026-12-02 10:00:00',
    ]);

    Livewire::actingAs($admin)
        ->test(EditUser::class, ['record' => $user->getKey()])
        ->fillForm(['name' => 'Updated User'])
        ->call('save')
        ->assertHasNoFormErrors();

    $updatedUser = $user->refresh();

    expect($updatedUser->name)->toBe('Updated User')
        ->and($updatedUser->campus_status)->toBe('verified')
        ->and($updatedUser->campus_university)->toBe('Université de Matadi')
        ->and($updatedUser->campus_semester_goal)->toBe('Réussir le semestre')
        ->and($updatedUser->campus_consent_at?->toDateTimeString())->toBe('2026-12-01 10:00:00')
        ->and($updatedUser->campus_verified_at?->toDateTimeString())->toBe('2026-12-02 10:00:00');
});

it('persists the edited full name when first and last names already exist', function (): void {
    Filament::setCurrentPanel('admin');

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $user = User::factory()->create([
        'name' => 'Old Stored Name',
        'first_name' => 'Jean',
        'last_name' => 'Dupont',
    ]);

    Livewire::actingAs($admin)
        ->test(EditUser::class, ['record' => $user->getKey()])
        ->fillForm(['name' => 'Jean-Pierre Mutombo'])
        ->call('save')
        ->assertHasNoFormErrors();

    $updatedUser = $user->refresh();

    expect($updatedUser->getRawOriginal('name'))->toBe('Jean-Pierre Mutombo')
        ->and($updatedUser->name)->toBe('Jean-Pierre Mutombo')
        ->and($updatedUser->first_name)->toBe('Jean')
        ->and($updatedUser->last_name)->toBe('Dupont');
});

it('keeps the full name synchronized when the name parts are edited', function (): void {
    Filament::setCurrentPanel('admin');

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $user = User::factory()->create([
        'name' => 'Jean Dupont',
        'first_name' => 'Jean',
        'last_name' => 'Dupont',
    ]);

    Livewire::actingAs($admin)
        ->test(EditUser::class, ['record' => $user->getKey()])
        ->fillForm(['first_name' => 'Marie'])
        ->call('save')
        ->assertHasNoFormErrors();

    $updatedUser = $user->refresh();

    expect($updatedUser->getRawOriginal('name'))->toBe('Marie Dupont')
        ->and($updatedUser->name)->toBe('Marie Dupont')
        ->and($updatedUser->first_name)->toBe('Marie')
        ->and($updatedUser->last_name)->toBe('Dupont');
});

it('saves a valid Congolese phone number with its selected country', function (): void {
    Filament::setCurrentPanel('admin');

    Country::query()->create([
        'iso2' => 'CD',
        'iso3' => 'COD',
        'name' => 'République démocratique du Congo',
        'phone_code' => '243',
        'region' => 'Africa',
        'subregion' => 'Middle Africa',
        'status' => 1,
    ]);

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $user = User::factory()->create(['telephone' => null]);

    Livewire::actingAs($admin)
        ->test(EditUser::class, ['record' => $user->getKey()])
        ->fillForm([
            'telephone' => '+243990255901',
            'telephone_country' => 'CD',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($user->refresh()->telephone)->toBe('+243990255901');
});

it('saves an international phone number when the hidden country state is absent', function (): void {
    Filament::setCurrentPanel('admin');

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $user = User::factory()->create(['telephone' => null]);

    Livewire::actingAs($admin)
        ->test(EditUser::class, ['record' => $user->getKey()])
        ->fillForm([
            'telephone' => '+243990255901',
            'telephone_country' => null,
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    expect($user->refresh()->telephone)->toBe('+243990255901');
});

it('shows invalid phone validation on the visible telephone field', function (): void {
    Filament::setCurrentPanel('admin');

    Country::query()->create([
        'iso2' => 'CD',
        'iso3' => 'COD',
        'name' => 'République démocratique du Congo',
        'phone_code' => '243',
        'region' => 'Africa',
        'subregion' => 'Middle Africa',
        'status' => 1,
    ]);

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $user = User::factory()->create(['telephone' => null]);

    Livewire::actingAs($admin)
        ->test(EditUser::class, ['record' => $user->getKey()])
        ->fillForm([
            'telephone' => '123',
            'telephone_country' => 'CD',
        ])
        ->call('save')
        ->assertHasFormErrors(['telephone']);
});

it('saves an existing user profile with phone, role, and structured preferences intact', function (): void {
    Filament::setCurrentPanel('admin');

    Country::query()->create([
        'iso2' => 'CD',
        'iso3' => 'COD',
        'name' => 'République démocratique du Congo',
        'phone_code' => '243',
        'region' => 'Africa',
        'subregion' => 'Middle Africa',
        'status' => 1,
    ]);

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $user = User::factory()->create([
        'name' => 'Gauthier Lobanga',
        'first_name' => 'Jean',
        'last_name' => 'Dupont',
        'telephone' => '+243990255901',
        'professional_title' => 'Software Engineer & Développeur web full-stack',
        'bio' => 'Formateur et développeur.',
        'social_links' => ['github' => 'https://github.com/gauthierlobanga'],
        'preferences' => ['locale' => 'fr', 'currency' => 'CDF'],
        'email_verified_at' => now(),
        'two_factor_confirmed_at' => now(),
        'campus_status' => 'not_requested',
    ]);
    $user->assignRole(Role::findOrCreate('super_admin', 'web'));

    $component = Livewire::actingAs($admin)
        ->test(EditUser::class, ['record' => $user->getKey()])
        ->fillForm([
            'social_links' => [
                'github' => 'https://github.com/gauthierlobanga',
                'linkedin' => 'https://www.linkedin.com/in/gauthier-lobanga',
            ],
            'preferences' => ['locale' => 'en', 'currency' => 'USD'],
        ]);

    $component->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified()
        ->assertRedirect(UserResource::getUrl('index'));

    $updatedUser = $user->refresh();

    expect($updatedUser->telephone)->toBe('+243990255901')
        ->and($updatedUser->professional_title)->toBe('Software Engineer & Développeur web full-stack')
        ->and($updatedUser->social_links)->toBe([
            'github' => 'https://github.com/gauthierlobanga',
            'linkedin' => 'https://www.linkedin.com/in/gauthier-lobanga',
        ])
        ->and($updatedUser->preferences)->toBe(['locale' => 'en', 'currency' => 'USD'])
        ->and($updatedUser->hasRole('super_admin'))->toBeTrue();
});

it('updates a user avatar from the Filament edit form', function (): void {
    Filament::setCurrentPanel('admin');
    Storage::fake('public');

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $user = User::factory()->create();
    $user->addMedia(UploadedFile::fake()->image('old-avatar.png', 400, 400))
        ->toMediaCollection('avatar');

    Livewire::actingAs($admin)
        ->test(EditUser::class, ['record' => $user->getKey()])
        ->fillForm(['avatar' => UploadedFile::fake()->image('gaudev-avatar.png', 400, 400)])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified()
        ->assertRedirect(UserResource::getUrl('index'));

    expect($user->fresh()->getMedia('avatar'))->toHaveCount(1);
});
