<?php

use App\Models\Formation;
use App\Models\ModuleProject;
use App\Models\Project;
use App\Models\Skill;
use App\Models\User;
use Database\Seeders\FormationCategorySeeder;
use Database\Seeders\FormationModuleSeeder;
use Database\Seeders\FormationSeeder;
use Database\Seeders\ProjectSeeder;
use Database\Seeders\SkillCategorySeeder;
use Database\Seeders\SkillEvidenceSeeder;
use Database\Seeders\SkillSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->withoutVite();
});

it('seeds detailed learning paths and project briefs idempotently', function (): void {
    User::factory()->create();

    $this->seed(FormationCategorySeeder::class);
    $this->seed(SkillCategorySeeder::class);
    $this->seed(SkillSeeder::class);
    $this->seed(ProjectSeeder::class);
    $this->seed(FormationSeeder::class);
    $this->seed(FormationModuleSeeder::class);
    $this->seed(SkillEvidenceSeeder::class);

    $formation = Formation::query()
        ->with(['modules.projects', 'modules.prerequisiteModule'])
        ->where('slug', 'laravel-applications-metier')
        ->firstOrFail();
    $modules = $formation->modules;
    $project = Project::query()->where('slug', 'gaudev-portfolio-plateforme-apprentissage')->firstOrFail();
    $laravel = Skill::query()->where('name', 'Laravel')->firstOrFail();

    expect($modules)->toHaveCount(5)
        ->and($modules->first()->prerequisite_module_id)->toBeNull()
        ->and($modules->last()->prerequisite_module_id)->not->toBeNull()
        ->and($modules->every(fn ($module): bool => $module->projects->isNotEmpty()
            && filled($module->projects->first()->description)
            && $module->objectives !== []))->toBeTrue()
        ->and($project->getPlainTextContent(1000))->toContain('certificats vérifiables')
        ->and($project->problematic)->toBeArray()
        ->and($laravel->projects->contains($project))->toBeTrue()
        ->and($laravel->formationModules->contains(fn ($module): bool => $module->formation_id === $formation->getKey()))->toBeTrue();

    $this->seed(FormationSeeder::class);
    $this->seed(FormationModuleSeeder::class);
    $this->seed(ProjectSeeder::class);
    $this->seed(SkillEvidenceSeeder::class);

    expect(Formation::query()->where('slug', 'laravel-applications-metier')->count())->toBe(1)
        ->and(Formation::query()->where('slug', 'laravel-applications-metier')->first()->modules()->count())->toBe(5)
        ->and(ModuleProject::query()->whereHas('module.formation', fn ($query) => $query->where('slug', 'laravel-applications-metier'))->count())->toBe(5)
        ->and(Project::query()->where('slug', 'gaudev-portfolio-plateforme-apprentissage')->count())->toBe(1);

    Livewire::test('pages::skills.index')
        ->assertSee('Compétences documentées')
        ->assertSee('Gaudev — Portfolio professionnel et plateforme d’apprentissage')
        ->assertSee('Modéliser les données et les règles métier');
});
