<?php

use App\Models\Formation;
use App\Models\User;
use App\Services\WorldLocationService;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Nnjeim\World\Models\City;
use Nnjeim\World\Models\Country;
use Nnjeim\World\Models\State;

function seedWorldSampleCountries(): array
{
    Cache::forget('world.location.countries.v1');

    $cd = Country::query()->create([
        'iso2' => 'CD',
        'name' => 'Congo (The Democratic Republic of the)',
        'status' => 1,
        'phone_code' => '243',
        'iso3' => 'COD',
        'region' => 'Africa',
        'subregion' => 'Middle Africa',
    ]);
    $fr = Country::query()->create([
        'iso2' => 'FR',
        'name' => 'France',
        'status' => 1,
        'phone_code' => '33',
        'iso3' => 'FRA',
        'region' => 'Europe',
        'subregion' => 'Western Europe',
    ]);

    $kinState = State::query()->create([
        'country_id' => $cd->getKey(),
        'name' => 'Kinshasa',
        'country_code' => 'CD',
    ]);
    $idfState = State::query()->create([
        'country_id' => $fr->getKey(),
        'name' => 'Île-de-France',
        'country_code' => 'FR',
    ]);

    City::query()->create([
        'country_id' => $cd->getKey(),
        'state_id' => $kinState->getKey(),
        'name' => 'Kinshasa',
        'country_code' => 'CD',
    ]);
    City::query()->create([
        'country_id' => $cd->getKey(),
        'state_id' => $kinState->getKey(),
        'name' => 'Lubumbashi',
        'country_code' => 'CD',
    ]);
    City::query()->create([
        'country_id' => $fr->getKey(),
        'state_id' => $idfState->getKey(),
        'name' => 'Paris',
        'country_code' => 'FR',
    ]);
    City::query()->create([
        'country_id' => $fr->getKey(),
        'state_id' => $idfState->getKey(),
        'name' => 'Lyon',
        'country_code' => 'FR',
    ]);

    return [$cd, $fr];
}

it('resolves countries and searches cities dynamically from nnjeim/world tables', function (): void {
    [$cd, $fr] = seedWorldSampleCountries();

    $service = app(WorldLocationService::class);
    $countries = $service->countries();
    $cdCities = $service->citiesForCountry($cd->name, 'kin');
    $frCities = $service->citiesForCountry('FR', 'par');

    expect(collect($countries)->pluck('iso2')->all())->toContain('CD', 'FR')
        ->and($cdCities)->toHaveCount(1)
        ->and($cdCities[0]['name'])->toBe('Kinshasa')
        ->and($frCities)->toHaveCount(1)
        ->and($frCities[0]['name'])->toBe('Paris');

    $this->getJson(route('locations.cities', ['country' => $cd->name, 'q' => 'Lub']))
        ->assertOk()
        ->assertJsonPath('cities.0.name', 'Lubumbashi');
});

it('auto-detects session country and city into formation registration select pickers', function (): void {
    [$cd, $fr] = seedWorldSampleCountries();
    session(['country' => 'CD', 'city' => 'Kinshasa']);

    $learner = User::factory()->create(['email_verified_at' => now()])->fresh();
    $formation = Formation::factory()->create([
        'slug' => 'world-location-formation',
        'title' => 'Formation World Geo',
        'price' => 30,
        'currency' => 'EUR',
        'status' => 'upcoming',
        'is_active' => true,
        'published_at' => now()->subDay(),
        'registration_deadline' => now()->addDays(10),
        'requires_admission_test' => false,
    ]);

    $this->withoutVite()
        ->actingAs($learner)
        ->get(route('formations.registration', $formation->slug))
        ->assertOk()
        ->assertSee('Rechercher un pays', false)
        ->assertSee('Rechercher une ville', false)
        ->assertSee('Kinshasa');

    Livewire::actingAs($learner)
        ->test('pages::formations.registration', ['formation' => $formation])
        ->assertSet('registrationDetails.country', $cd->name)
        ->assertSet('registrationDetails.city', 'Kinshasa')
        ->assertSet('registrationDetails.telephone_country', 'CD')
        ->set('registrationDetails.country', $fr->name)
        ->assertSet('registrationDetails.city', '')
        ->assertSet('registrationDetails.telephone_country', 'FR');
});
