<?php

use App\Models\Formation;
use App\Models\FormationRegistration;
use App\Models\User;
use Livewire\Livewire;

it('exposes the public portfolio, search, gallery, and help pages in the shared navigation', function () {
    $this->withoutVite()
        ->get(route('home'))
        ->assertOk()
        ->assertSee(route('services.index', absolute: false), false)
        ->assertSee(route('search', absolute: false), false)
        ->assertSee(route('gallery', absolute: false), false)
        ->assertSee(route('faq', absolute: false), false)
        ->assertSee('aria-current="page"', false);
});

it('provides account, security, and training navigation in the learner workspace', function () {
    $user = User::factory()->create();
    $formation = Formation::factory()->create(['price' => 0]);

    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $user->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);

    $this->actingAs($user)
        ->withoutVite()
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee(route('formations.suivi', absolute: false), false)
        ->assertSee(route('profile.edit', absolute: false), false)
        ->assertSee(route('security.edit', absolute: false), false)
        ->assertSee('Espace Apprenant');
});

it('renders an accessible empty state in the project gallery', function () {
    Livewire::withoutLazyLoading()
        ->test('pages::site.gallery')
        ->assertSee('Aucun contenu trouvé')
        ->assertSee(route('contact', absolute: false), false);
});
