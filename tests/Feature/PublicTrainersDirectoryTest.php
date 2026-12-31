<?php

use App\Models\Formation;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Role;
use App\Models\User;
use Livewire\Livewire;

function publicTrainerDirectoryRole(string $name): Role
{
    $role = Role::query()->where('name', $name)->where('guard_name', 'web')->first();

    return $role ?? Role::findOrCreate($name, 'web');
}

it('lists active, verified trainer-dashboard users who explicitly publish their profiles', function (): void {
    $publicTrainer = User::factory()->create([
        'name' => 'Amina Formatrice',
        'email' => 'amina@example.test',
        'telephone' => '+243990000001',
        'trainer_profile_public' => true,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $publicTrainer->assignRole(publicTrainerDirectoryRole('trainer'));

    $privateTrainer = User::factory()->create([
        'name' => 'Profil Formateur Privé',
        'trainer_profile_public' => false,
    ]);
    $privateTrainer->assignRole(publicTrainerDirectoryRole('trainer'));

    $inactiveTrainer = User::factory()->create([
        'name' => 'Formateur Inactif',
        'trainer_profile_public' => true,
    ]);
    $inactiveTrainer->forceFill(['is_active' => false])->saveQuietly();
    $inactiveTrainer->assignRole(publicTrainerDirectoryRole('trainer'));

    $unverifiedTrainer = User::factory()->unverified()->create([
        'name' => 'Formateur Non Vérifié',
        'trainer_profile_public' => true,
    ]);
    $unverifiedTrainer->assignRole(publicTrainerDirectoryRole('trainer'));

    $administrator = User::factory()->create([
        'name' => 'Administrateur Seulement',
        'trainer_profile_public' => true,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $administrator->assignRole(publicTrainerDirectoryRole('admin'));

    $response = $this->get(route('formateurs.index'));

    $response->assertOk()
        ->assertSee($publicTrainer->name)
        ->assertSee($administrator->name)
        ->assertDontSee($privateTrainer->name)
        ->assertDontSee($inactiveTrainer->name)
        ->assertDontSee($unverifiedTrainer->name)
        ->assertDontSee($publicTrainer->email)
        ->assertDontSee($publicTrainer->telephone);
});

it('shows only permitted profile data and HTTPS social links on a public trainer profile', function (): void {
    $trainer = User::factory()->create([
        'name' => 'Nadia Kanku',
        'email' => 'nadia@example.test',
        'telephone' => '+243990000002',
        'professional_title' => 'Formatrice Laravel',
        'bio' => 'Elle accompagne les équipes dans leurs projets web.',
        'trainer_domains' => ['Développement web'],
        'trainer_skills' => ['Laravel', 'Livewire'],
        'social_links' => [
            'github' => 'https://github.com/nadia',
            'linkedin' => 'http://linkedin.example/nadia',
            'x' => 'https://x.com/nadia',
            'website' => 'https://nadia.example.test/portfolio',
        ],
        'trainer_profile_public' => true,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $trainer->assignRole(publicTrainerDirectoryRole('formateur'));

    $response = $this->get(route('formateurs.show', $trainer));

    $response->assertOk()
        ->assertSee($trainer->name)
        ->assertSee($trainer->professional_title)
        ->assertSee($trainer->bio)
        ->assertSee('Laravel')
        ->assertSee('https://github.com/nadia')
        ->assertSee('https://x.com/nadia')
        ->assertSee('href="https://nadia.example.test/portfolio"', false)
        ->assertDontSee('mailto:')
        ->assertDontSee('http://linkedin.example/nadia')
        ->assertDontSee($trainer->email)
        ->assertDontSee($trainer->telephone);
});

it('returns not found when a trainer has not made their profile public', function (): void {
    $trainer = User::factory()->create([
        'trainer_profile_public' => false,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $trainer->assignRole(publicTrainerDirectoryRole('trainer'));

    $this->get(route('formateurs.show', $trainer))->assertNotFound();
});

it('saves trainer domains, skills, and the explicit public-profile choice', function (): void {
    $trainer = User::factory()->create();
    $trainer->assignRole(publicTrainerDirectoryRole('trainer'));

    Livewire::actingAs($trainer)
        ->test('pages::settings.profile')
        ->set('name', $trainer->name)
        ->set('email', $trainer->email)
        ->set('professionalTitle', 'Formatrice Laravel')
        ->set('trainerDomainsInput', "Laravel\nDéveloppement web\nLaravel")
        ->set('trainerSkillsInput', "Livewire\nTailwind CSS")
        ->set('publicTrainerProfile', true)
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $trainer->refresh();

    expect($trainer->trainer_profile_public)->toBeTrue()
        ->and($trainer->trainer_domains)->toBe(['Laravel', 'Développement web'])
        ->and($trainer->trainer_skills)->toBe(['Livewire', 'Tailwind CSS']);
});

it('lets trainer-dashboard administrators publish their profile', function (): void {
    $administrator = User::factory()->create([
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $administrator->assignRole(publicTrainerDirectoryRole('admin'));

    Livewire::actingAs($administrator)
        ->test('pages::settings.profile')
        ->assertSee('Publier ma fiche dans Nos formateurs')
        ->set('publicTrainerProfile', true)
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    expect($administrator->fresh()->trainer_profile_public)->toBeTrue();

    $this->get(route('formateurs.index'))
        ->assertOk()
        ->assertSee($administrator->name);
});

it('rejects non-HTTPS links in trainer profile settings', function (): void {
    $trainer = User::factory()->create();
    $trainer->assignRole(Role::findOrCreate('trainer', 'web'));

    Livewire::actingAs($trainer)
        ->test('pages::settings.profile')
        ->set('name', $trainer->name)
        ->set('email', $trainer->email)
        ->set('githubUrl', 'http://github.com/nadia')
        ->call('updateProfileInformation')
        ->assertHasErrors(['githubUrl']);
});

it('does not allow non-trainers to publish trainer profiles', function (): void {
    $learner = User::factory()->create([
        'trainer_profile_public' => false,
    ]);

    Livewire::actingAs($learner)
        ->test('pages::settings.profile')
        ->set('name', $learner->name)
        ->set('email', $learner->email)
        ->set('publicTrainerProfile', true)
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    expect($learner->fresh()->trainer_profile_public)->toBeFalse();
});

it('adds only public trainer profiles to the sitemap', function (): void {
    $publicTrainer = User::factory()->create([
        'trainer_profile_public' => true,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $publicTrainer->assignRole(publicTrainerDirectoryRole('trainer'));

    $privateTrainer = User::factory()->create([
        'trainer_profile_public' => false,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $privateTrainer->assignRole(publicTrainerDirectoryRole('trainer'));

    $response = $this->get(route('sitemap'));

    $response->assertOk()
        ->assertSee(route('formateurs.index'), false)
        ->assertSee(route('formateurs.show', $publicTrainer), false)
        ->assertDontSee(route('formateurs.show', $privateTrainer), false);
});

it('displays published formations and articles on a public trainer profile and hides drafts', function (): void {
    $trainer = User::factory()->create([
        'name' => 'Marc Formateur',
        'trainer_profile_public' => true,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $trainer->assignRole(publicTrainerDirectoryRole('trainer'));

    $publishedFormation = Formation::factory()->create([
        'user_id' => $trainer->getKey(),
        'title' => 'Laravel avancé publié',
        'is_active' => true,
        'published_at' => now()->subDay(),
    ]);
    $draftFormation = Formation::factory()->create([
        'user_id' => $trainer->getKey(),
        'title' => 'Formation brouillon masquée',
        'is_active' => false,
        'published_at' => null,
    ]);

    $publishedPost = Post::factory()->create([
        'user_id' => $trainer->getKey(),
        'title' => 'Article publié du formateur',
        'status' => 'published',
        'published_at' => now()->subDay(),
    ]);
    $postCategory = PostCategory::query()->create([
        'nom' => 'Laravel & PHP',
        'slug' => 'laravel-php-trainer-test',
        'est_active' => true,
    ]);
    $publishedPost->categories()->attach($postCategory->getKey());
    $draftPost = Post::factory()->create([
        'user_id' => $trainer->getKey(),
        'title' => 'Article brouillon masqué',
        'status' => 'draft',
        'published_at' => null,
    ]);

    $response = $this->get(route('formateurs.show', $trainer));

    $response->assertOk()
        ->assertSee($publishedFormation->title)
        ->assertDontSee($draftFormation->title)
        ->assertSee($publishedPost->title)
        ->assertSee('Laravel & PHP')
        ->assertDontSee($draftPost->title);
});
