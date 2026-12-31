<?php

use App\Models\Formation;
use App\Models\FormationRegistration;
use App\Models\Post;
use App\Models\Project;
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

it('places active gallery filters on their own row beneath the controls', function () {
    Livewire::test('pages::site.gallery', ['activeType' => 'article'])
        ->assertSee('Type · Articles')
        ->assertSeeHtml('aria-label="Filtres actifs"')
        ->assertSeeHtml('xl:grid-cols-[minmax(0,1fr)_auto]')
        ->assertSeeHtml('xl:col-span-2');
});

it('uses the accessible responsive select for gallery sorting', function () {
    Livewire::test('pages::site.gallery')
        ->assertSeeHtml('<button id="gallery-sort"')
        ->assertSeeHtml('role="combobox"')
        ->assertSeeHtml('aria-label="Trier la galerie"');
});

it('sorts and searches articles beyond the recent catalogue window', function () {
    $this->freezeTime();

    $author = User::factory()->create();

    for ($index = 0; $index < 25; $index++) {
        Post::factory()->recycle($author)->published()->create([
            'title' => $index === 0 ? 'Oldest unique gallery article' : "Gallery article {$index}",
            'slug' => "gallery-article-{$index}",
            'published_at' => $index === 0 ? now()->subYears(2) : now()->subDays(25 - $index),
        ]);
    }

    Livewire::test('pages::site.gallery', ['activeType' => 'article', 'sort' => 'oldest'])
        ->assertSee('Oldest unique gallery article')
        ->set('sort', 'recent')
        ->set('search', 'Oldest unique gallery article')
        ->assertSee('Oldest unique gallery article');
});

it('renders public learners with their active formations and pinned projects on the learners index page', function () {
    $learner = User::factory()->create([
        'name' => 'Amina Kabasele',
        'public_learning_profile' => true,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $formation = Formation::factory()->create([
        'title' => 'Laravel Architecture Moderne',
        'price' => 0,
        'is_active' => true,
        'published_at' => now()->subDay(),
    ]);

    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $learner->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);

    $activeProject = Project::factory()->create([
        'title' => 'API Portfolio Temps Réel',
        'is_active' => true,
    ]);

    $inactiveProject = Project::factory()->create([
        'title' => 'Projet Brouillon Caché',
        'is_active' => false,
    ]);

    $learner->pinnedProjects()->attach($activeProject->getKey(), ['position' => 1]);
    $learner->pinnedProjects()->attach($inactiveProject->getKey(), ['position' => 2]);

    $this->withoutVite()
        ->get(route('learners.index'))
        ->assertOk()
        ->assertSee('Amina Kabasele')
        ->assertSee('Laravel Architecture Moderne')
        ->assertSee('API Portfolio Temps Réel')
        ->assertDontSee('Projet Brouillon Caché');
});
