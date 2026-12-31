<?php

use App\Models\Certification;
use App\Models\Project;
use App\Models\Skill;
use App\Models\SkillCategory;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->withoutVite();
});

it('uses a responsive listbox for skill sorting', function (): void {
    Livewire::test('pages::skills.index')
        ->assertSeeHtml('id="skills-sort"')
        ->assertSeeHtml('role="combobox"')
        ->assertSeeHtml('aria-label="Trier les compétences"')
        ->assertSee('Niveau max')
        ->assertSee('Titre A')
        ->assertDontSeeHtml('backdrop-blur-xl')
        ->assertDontSeeHtml('<select id="skills-sort"');
});

it('keeps skill category cards dark while hovering in dark mode', function (): void {
    $category = SkillCategory::query()->create([
        'name' => 'Outils',
        'sort_order' => 1,
    ]);
    Skill::query()->create([
        'name' => 'PHP',
        'level' => 83,
        'skill_category_id' => $category->getKey(),
    ]);

    Livewire::test('pages::skills.index')
        ->assertSeeHtml('dark:hover:bg-[#102019]');
});

it('omits mastery percentages from skill domain cards while retaining the documented count', function (): void {
    $category = SkillCategory::query()->create([
        'name' => 'Outils',
        'sort_order' => 1,
    ]);
    Skill::query()->create([
        'name' => 'PHP',
        'level' => 83,
        'skill_category_id' => $category->getKey(),
    ]);

    Livewire::test('pages::skills.index')
        ->assertSee('PHP')
        ->assertSee('documentées')
        ->assertDontSeeHtml('83%</span>');
});

it('renders a centered 3D placeholder for skills without a logo', function (): void {
    $category = SkillCategory::query()->create([
        'name' => 'Outils',
        'sort_order' => 1,
    ]);
    Skill::query()->create([
        'name' => 'Docker',
        'level' => 80,
        'skill_category_id' => $category->getKey(),
    ]);

    Livewire::test('pages::skills.index')
        ->assertSee('Docker')
        ->assertSeeHtml('data-skill-logo-placeholder')
        ->assertSeeHtml('viewBox="0 0 40 40"');
});

it('normalizes skill search and filter state from the url', function () {
    Livewire::test('pages::skills.index', [
        'search' => '   '.str_repeat('Laravel ', 20).'   ',
        'filter' => 'not-a-category',
        'sort' => 'invalid-sort',
    ])
        ->assertSet('search', mb_substr(trim(str_repeat('Laravel ', 20)), 0, 120))
        ->assertSet('filter', 'all')
        ->assertSet('sort', 'level-desc');
});

it('resets skill pagination when search and filters change', function () {
    Livewire::test('pages::skills.index')
        ->call('gotoPage', 2)
        ->assertSet('paginators.page', 2)
        ->set('search', '  Laravel  ')
        ->assertSet('search', 'Laravel')
        ->assertSet('paginators.page', 1)
        ->call('gotoPage', 2)
        ->set('sort', 'invalid-sort')
        ->assertSet('sort', 'level-desc')
        ->assertSet('paginators.page', 1);
});

it('shows only active project and certification evidence for a skill', function () {
    $skill = Skill::query()->create([
        'name' => 'Laravel',
        'level' => 85,
    ]);
    $project = Project::factory()->create([
        'title' => 'Plateforme de formation',
        'slug' => 'plateforme-formation',
        'is_active' => true,
    ]);
    $inactiveProject = Project::factory()->create([
        'title' => 'Projet privé',
        'slug' => 'projet-prive',
        'is_active' => false,
    ]);
    $certification = Certification::query()->create([
        'name' => 'Laravel Certified',
        'issuer' => 'Laravel',
        'credential_url' => 'https://example.com/credential',
        'is_active' => true,
        'sort_order' => 1,
    ]);
    $inactiveCertification = Certification::query()->create([
        'name' => 'Certification archivée',
        'is_active' => false,
        'sort_order' => 2,
    ]);

    $skill->projects()->attach([$project->getKey(), $inactiveProject->getKey()]);
    $skill->certifications()->attach([$certification->getKey(), $inactiveCertification->getKey()]);

    Livewire::test('pages::skills.index')
        ->assertSee('Plateforme de formation')
        ->assertSee('Laravel Certified')
        ->assertSee('https://example.com/credential')
        ->assertDontSee('Projet privé')
        ->assertDontSee('Certification archivée');
});
