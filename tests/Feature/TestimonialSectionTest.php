<?php

use App\Models\Testimonial;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->withoutVite();
});

it('renders the testimonial section empty state on the home page', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee(__('Aucun témoignage pour le moment'));
});

it('shows a single testimonial without carousel controls', function (): void {
    Testimonial::query()->create([
        'name' => 'Nadia Kanku',
        'role' => 'Directrice',
        'type' => 'E-commerce',
        'company' => 'Kivu Market',
        'content' => 'Une collaboration très réussie.',
        'is_active' => true,
    ]);

    Livewire::test('testimonials.testimonials')
        ->assertOk()
        ->assertSee('Nadia Kanku')
        ->assertSee('Directrice · Kivu Market')
        ->assertSee('E-commerce')
        ->assertSee('Une collaboration très réussie.')
        ->assertDontSee('data-testimonial-autoplay-toggle', false);
});

it('renders uploaded testimonial photos in the spotlight and carousel choices', function (): void {
    Storage::fake('public');

    $testimonial = Testimonial::query()->create([
        'name' => 'Nadia Kanku',
        'role' => 'Directrice',
        'type' => 'E-commerce',
        'company' => 'Kivu Market',
        'content' => 'Une collaboration très réussie.',
        'is_active' => true,
    ]);
    $testimonial->forceFill([
        'created_at' => now()->subMinute(),
        'updated_at' => now()->subMinute(),
    ])->save();

    Testimonial::query()->create([
        'name' => 'David Mbuyi',
        'role' => 'Fondateur',
        'type' => 'Dashboard',
        'company' => 'Mbuyi Services',
        'content' => 'Le suivi de notre activité est plus simple.',
        'is_active' => true,
    ]);

    $testimonial->addMedia(UploadedFile::fake()->image('nadia.png', 200, 200))
        ->toMediaCollection('photo');

    $photoUrl = $testimonial->photo_url;
    $component = Livewire::test('testimonials.testimonials')
        ->assertOk()
        ->assertSee($photoUrl, false)
        ->assertSee('x-if="current.photoUrl"', false)
        ->assertSee('x-on:error="current.photoUrl = null"', false)
        ->assertSee('David Mbuyi')
        ->assertDontSee('src=""', false);

    expect($photoUrl)->not->toBeEmpty()
        ->and(substr_count($component->html(), $photoUrl))->toBe(1);
});

it('shows multiple testimonial choices and pause control', function (): void {
    Testimonial::query()->create([
        'name' => 'David Mbuyi',
        'role' => 'Fondateur',
        'type' => 'Dashboard',
        'company' => 'Mbuyi Services',
        'content' => 'Le suivi de notre activité est plus simple.',
        'is_active' => true,
    ]);
    Testimonial::query()->create([
        'name' => 'Aline Nsimba',
        'role' => 'Responsable',
        'type' => 'Microfinance',
        'company' => 'Finance Plus',
        'content' => 'Une application claire et efficace.',
        'is_active' => true,
    ]);
    Testimonial::query()->create([
        'name' => 'Moussa Kalume',
        'role' => 'Consultant',
        'type' => null,
        'company' => 'Kalume Conseil',
        'content' => 'Un accompagnement attentif.',
        'is_active' => true,
    ]);

    $component = Livewire::test('testimonials.testimonials')
        ->assertOk()
        ->assertSee('David Mbuyi')
        ->assertSee('Aline Nsimba')
        ->assertSee('Consultant')
        ->assertSee('Dashboard')
        ->assertSee('Microfinance')
        ->assertDontSee('data-testimonial-autoplay-toggle', false);

    expect(substr_count($component->html(), 'data-testimonial-item'))->toBe(3);
});
