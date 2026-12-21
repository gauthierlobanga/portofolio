<?php

use App\Models\Project;
use App\Models\Service;
use App\Settings\AboutSettings;
use Illuminate\Support\Facades\Cache;

use function Pest\Laravel\get;

it('loads the home page', function () {
    get('/')->assertOk();
});

it('renders active home services and projects when the previous section counts are stale', function () {
    Service::factory()->create([
        'title' => 'Service visible sur l’accueil',
        'slug' => 'service-visible-accueil',
        'is_active' => true,
    ]);

    Project::factory()->create([
        'title' => 'Projet visible sur l’accueil',
        'slug' => 'projet-visible-accueil',
        'status' => 'completed',
        'is_active' => true,
    ]);

    Cache::put('home_stats', [
        'projects' => 0,
        'posts' => 0,
        'testimonials' => 0,
        'services' => 0,
    ], now()->addHour());

    get('/')
        ->assertOk()
        ->assertSee('data-home-section="services"', false)
        ->assertSee('Service visible sur l’accueil')
        ->assertSee('data-home-section="projects"', false)
        ->assertSee('Projet visible sur l’accueil');
});

it('loads the about page', function () {
    get('/about')->assertOk();
});

it('renders dynamic impact statistics from settings', function () {
    app(AboutSettings::class)->impact_stats = [
        [
            'value' => '999',
            'label' => 'Statistique test',
            'icon' => 'M12 14l9-5-9-5-9 5 9 5z',
        ],
    ];
    app(AboutSettings::class)->save();

    get('/about')
        ->assertOk()
        ->assertSee('Statistique test')
        ->assertSee('999');
});

it('loads the contact page', function () {
    get('/contact')->assertOk();
});

it('loads the gallery page', function () {
    get('/gallery')->assertOk();
});

it('loads the services page with active services', function () {
    Service::factory()->create([
        'title' => 'Service visible sur la page services',
        'slug' => 'service-visible-page-services',
        'is_active' => true,
    ]);

    get('/services')
        ->assertOk()
        ->assertSee('Service visible sur la page services');
});

it('loads the projects page', function () {
    get('/projects')->assertOk();
});

it('loads the posts page', function () {
    get('/posts')->assertOk();
});

it('loads the legal pages', function () {
    get('/mentions-legales')->assertOk();
    get('/politique-confidentialite')->assertOk();
    get('/conditions-utilisation')->assertOk();
    get('/cookies')->assertOk();
});
