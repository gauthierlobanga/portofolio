<?php

use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Settings\AboutSettings;
use App\Settings\ErrorPagesSettings;
use App\Settings\SettingApp;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->withoutVite();
});

it('shows only active team members and sanitizes their rich biographies', function () {
    TeamMember::query()->create([
        'name' => 'Membre actif',
        'role' => 'Développeur',
        'bio' => '<p>Texte <strong>sûr</strong></p><script>alert(1)</script>',
        'social_links' => ['github' => 'javascript:alert(1)'],
        'is_active' => true,
    ]);
    TeamMember::query()->create([
        'name' => 'Membre désactivé',
        'role' => 'Ancien membre',
        'bio' => 'Ne doit pas apparaître',
        'is_active' => false,
    ]);

    Livewire::test('equipe.equipe')
        ->assertSee('Membre actif')
        ->assertSee('<strong>sûr</strong>', false)
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('href="javascript:alert(1)"', false)
        ->assertDontSee('Membre désactivé');
});

it('sanitizes rich testimonial content before rendering it publicly', function () {
    Testimonial::query()->create([
        'name' => 'Client satisfait',
        'content' => '<p>Retour <strong>positif</strong></p><script>alert(1)</script>',
        'is_active' => true,
    ]);

    Livewire::test('testimonials.testimonials')
        ->assertSee('Client satisfait')
        ->assertSee('<strong>positif</strong>', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

it('escapes plain text settings in the public posts banner', function () {
    $about = app(AboutSettings::class);
    $about->blog_banner_title = '<img src=x onerror=alert(1)>';
    $about->save();

    Livewire::withoutLazyLoading()
        ->test('pages::posts.index')
        ->assertDontSee('<img src=x onerror=alert(1)>', false)
        ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false);
});

it('sanitizes footer rich text before displaying it', function () {
    Http::fake(['api.github.com/*' => Http::response(['name' => 'Developer'], 200)]);

    $about = app(AboutSettings::class);
    $about->footer_text = '<p>Texte <strong>validé</strong></p><script>alert(1)</script>';
    $about->save();

    Livewire::test('footer.footer')
        ->assertSee('<strong>validé</strong>', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

it('rejects unsafe social link schemes in the public about page and footer', function () {
    Http::fake(['api.github.com/*' => Http::response(['name' => 'Developer'], 200)]);

    $settings = app(SettingApp::class);
    $settings->facebook_url = 'javascript:alert(1)';
    $settings->save();

    Livewire::test('pages::site.about')
        ->assertDontSee('href="javascript:alert(1)"', false);

    Livewire::test('footer.footer')
        ->assertDontSee('href="javascript:alert(1)"', false);
});

it('sanitizes administrator supplied svg markup on error pages', function () {
    $settings = app(ErrorPagesSettings::class);
    $settings->pages = [
        '404' => [
            'svg_code' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><script>alert(1)</script><circle cx="12" cy="12" r="8" onload="alert(2)" /></svg>',
        ],
    ];
    $settings->save();

    $this->get('/page-qui-nexiste-pas')
        ->assertNotFound()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('onload="alert(2)"', false)
        ->assertDontSee('cdnjs.cloudflare.com/ajax/libs/gsap', false);
});
