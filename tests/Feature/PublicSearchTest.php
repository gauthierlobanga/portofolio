<?php

use App\Models\Formation;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\Skill;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->withoutVite();
});

it('keeps public search scoped to published posts and active projects and services', function () {
    Post::factory()->draft()->create([
        'title' => 'Article brouillon confidentiel',
        'content' => 'public search phrase',
    ]);
    Post::factory()->published()->create([
        'title' => 'Article publié visible',
        'content' => 'public search phrase',
    ]);
    Project::factory()->create([
        'title' => 'Projet inactif confidentiel',
        'content' => 'public search phrase',
        'is_active' => false,
    ]);
    Project::factory()->create([
        'title' => 'Projet actif visible',
        'content' => 'public search phrase',
        'is_active' => true,
    ]);
    Service::factory()->create([
        'title' => 'Service inactif confidentiel',
        'content' => 'public search phrase',
        'is_active' => false,
    ]);
    Service::factory()->create([
        'title' => 'Service actif visible',
        'content' => 'public search phrase',
        'is_active' => true,
    ]);
    Formation::factory()->create([
        'title' => 'Formation publique visible',
        'subtitle' => 'public search phrase',
        'is_active' => true,
        'published_at' => now()->subMinute(),
    ]);
    Formation::factory()->create([
        'title' => 'Formation inactive confidentielle',
        'subtitle' => 'public search phrase',
        'is_active' => false,
        'published_at' => now()->subMinute(),
    ]);
    Skill::query()->create([
        'name' => 'Public Search Phrase skill',
        'level' => 80,
    ]);

    Livewire::test('pages::site.search')
        ->set('query', '  public   search phrase  ')
        ->assertSet('query', 'public search phrase')
        ->assertSee('Article publié visible')
        ->assertSee('Projet actif visible')
        ->assertSee('Service actif visible')
        ->assertSee('Formation publique visible')
        ->assertSee('Public Search Phrase skill')
        ->assertDontSee('Article brouillon confidentiel')
        ->assertDontSee('Projet inactif confidentiel')
        ->assertDontSee('Service inactif confidentiel')
        ->assertDontSee('Formation inactive confidentielle');
});

it('caps the public search query length', function () {
    Livewire::test('pages::site.search')
        ->set('query', str_repeat('portfolio ', 30))
        ->assertSet('query', mb_substr(trim(str_repeat('portfolio ', 30)), 0, 120));
});

it('matches common synonyms and a simple typo across published content', function () {
    Formation::factory()->create([
        'title' => 'Parcours de formation Laravel',
        'is_active' => true,
        'published_at' => now()->subMinute(),
    ]);

    Livewire::test('pages::site.search')
        ->set('query', 'cours laravle')
        ->assertSee('Parcours de formation Laravel');
});
