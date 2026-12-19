<?php

use App\Models\Announcement;
use App\Models\CommunityPost;
use App\Models\Post;
use App\Models\User;
use App\Support\SearchTerm;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('normalizes search terms and escapes SQL LIKE wildcards', function (): void {
    expect(SearchTerm::normalize(['array']))->toBe('')
        ->and(SearchTerm::normalize("  laravel\x00   livewire\n\t"))->toBe('laravel livewire')
        ->and(mb_strlen(SearchTerm::normalize(str_repeat('a', 250))))->toBe(120)
        ->and(SearchTerm::escapeLike('100%_test\\path'))->toBe('100\\%\\_test\\\\path')
        ->and(SearchTerm::like('100%_test'))->toBe('%100\\%\\_test%')
        ->and(SearchTerm::like('dev_ops', prefixOnly: true))->toBe('dev\\_ops%')
        ->and(SearchTerm::portableLikePattern('100%!_test'))->toBe('%100!%!!!_test%')
        ->and(SearchTerm::like('   '))->toBe('');
});

it('removes the duplicate inline close button from catalog search fields while keeping it on concours', function (): void {
    Post::factory()->create([
        'title' => 'Article de test recherche',
        'status' => 'published',
        'published_at' => now()->subDay(),
    ]);

    Livewire::withoutLazyLoading()
        ->test('pages::posts.index')
        ->assertDontSee('aria-label="Effacer la recherche"', false)
        ->assertSee('id="post-search"', false)
        ->assertSee('wire:loading.delay wire:target=', false)
        ->assertDontSee('wire:loading.delay.flex', false);

    Livewire::withoutLazyLoading()
        ->test('pages::projets.index')
        ->assertDontSee('aria-label="Effacer la recherche"', false)
        ->assertSee('id="project-search"', false)
        ->assertSee('wire:loading.delay wire:target=', false)
        ->assertDontSee('wire:loading.delay.flex', false);

    Livewire::withoutLazyLoading()
        ->test('pages::formations.index')
        ->assertDontSee('aria-label="Effacer la recherche"', false)
        ->assertSee('id="formation-search"', false)
        ->assertSee('wire:loading.delay wire:target=', false)
        ->assertDontSee('wire:loading.delay.flex', false);

    get(route('projects.index', ['q' => 'il']))
        ->assertOk();

    get(route('concours.index'))
        ->assertOk()
        ->assertSee('id="contest-search"', false)
        ->assertSee('aria-label="Effacer la recherche"', false);
});

it('treats wildcard characters literally in concours and community searches', function (): void {
    Announcement::factory()->create([
        'title' => 'Hackathon Printemps',
        'event_type' => 'competition',
        'target_audience' => 'all',
        'is_active' => true,
        'starts_at' => now()->subDay(),
    ]);

    Announcement::factory()->create([
        'title' => 'Défi 100% Laravel',
        'event_type' => 'competition',
        'target_audience' => 'all',
        'is_active' => true,
        'starts_at' => now()->subDay(),
    ]);

    Livewire::withQueryParams(['q' => '100%'])
        ->test('pages::concours.index')
        ->assertSee('Défi 100% Laravel')
        ->assertDontSee('Hackathon Printemps');

    get(route('concours.index', ['q' => '100%']))
        ->assertOk();

    $author = User::factory()->create(['email_verified_at' => now(), 'is_active' => true]);

    CommunityPost::query()->create([
        'user_id' => $author->getKey(),
        'category' => CommunityPost::CATEGORY_DISCUSSION,
        'title' => 'Discussion normale sans pourcent',
        'body' => 'Contenu standard de la communauté.',
    ]);

    CommunityPost::query()->create([
        'user_id' => $author->getKey(),
        'category' => CommunityPost::CATEGORY_DISCUSSION,
        'title' => 'Score 100% réussi',
        'body' => 'Retour d expérience avec un pourcentage.',
    ]);

    Livewire::test('pages::community')
        ->set('search', '100%')
        ->assertSee('Score 100% réussi')
        ->assertDontSee('Discussion normale sans pourcent');
});

it('handles array query input safely in the mentionable members search endpoint', function (): void {
    $viewer = User::factory()->create([
        'name' => 'Gauthier Test',
        'email_verified_at' => now(),
        'is_active' => true,
    ]);

    User::factory()->create([
        'name' => 'Membre Percent%',
        'email_verified_at' => now(),
        'is_active' => true,
    ]);

    actingAs($viewer)
        ->getJson(route('community.mentions.search', ['q' => ['injected']]))
        ->assertOk()
        ->assertJsonStructure(['members']);

    actingAs($viewer)
        ->getJson(route('community.mentions.search', ['q' => 'Percent%']))
        ->assertOk()
        ->assertJsonCount(1, 'members')
        ->assertJsonPath('members.0.name', 'Membre Percent%');
});
