<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

it('keeps the footer links visible without scroll-triggered or remote dependencies', function (): void {
    Cache::forget('github_developer_info');
    Http::fake();

    Livewire::test('footer.footer')
        ->assertSee('Navigation')
        ->assertSee(route('gallery'))
        ->assertSee(route('premium.index'))
        ->assertDontSee('footerScrollReveal', false)
        ->assertDontSee('data-animate=', false);

    Http::assertNothingSent();
});

it('renders the shared footer on public catalogue pages with a later page query', function (): void {
    foreach (['formations.index', 'posts.index', 'projects.index'] as $routeName) {
        $this->withoutVite()
            ->get(route($routeName, ['page' => 2]))
            ->assertOk()
            ->assertSee('site-footer', false)
            ->assertSee(route('gallery', absolute: false), false);
    }
});
