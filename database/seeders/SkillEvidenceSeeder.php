<?php

namespace Database\Seeders;

use App\Models\FormationModule;
use App\Models\Project;
use App\Models\Skill;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class SkillEvidenceSeeder extends Seeder
{
    public function run(): void
    {
        $skillIds = Skill::query()->pluck('id', 'name');
        $projects = Project::query()
            ->whereIn('slug', [
                'gaudev-portfolio-plateforme-apprentissage',
                'etude-de-cas-gestion-interventions-techniques',
                'etude-de-cas-api-reservation-services',
                'etude-de-cas-stock-commandes-multisites',
                'etude-de-cas-workflow-editorial',
                'pipeline-livraison-laravel-docker',
            ])
            ->get()
            ->keyBy('slug');

        $projectEvidence = [
            'gaudev-portfolio-plateforme-apprentissage' => ['PHP', 'Laravel', 'Livewire', 'FilamentPHP', 'Tailwind CSS', 'MySQL', 'Pest', 'API REST', 'Alpine.js'],
            'etude-de-cas-gestion-interventions-techniques' => ['Laravel', 'Livewire', 'FilamentPHP', 'MySQL', 'SQL', 'Pest', 'Accessibilité web'],
            'etude-de-cas-api-reservation-services' => ['PHP', 'Laravel', 'API REST', 'Laravel Sanctum', 'OpenAPI', 'MySQL', 'Pest'],
            'etude-de-cas-stock-commandes-multisites' => ['Laravel', 'FilamentPHP', 'MySQL', 'SQL', 'Pest'],
            'etude-de-cas-workflow-editorial' => ['Laravel', 'Livewire', 'FilamentPHP', 'MySQL', 'Tailwind CSS', 'Accessibilité web'],
            'pipeline-livraison-laravel-docker' => ['Laravel', 'PHP', 'Docker', 'Git', 'GitHub Actions', 'Pest'],
        ];

        foreach ($projectEvidence as $slug => $skillNames) {
            $project = $projects->get($slug);

            if (! $project) {
                $this->command?->warn("Projet de preuve manquant : {$slug}.");

                continue;
            }

            $project->skills()->syncWithoutDetaching($this->existingSkillIds($skillIds, $skillNames));
        }

        $modules = FormationModule::query()
            ->whereIn('slug', [
                'laravel-applications-metier-modele-domaine',
                'laravel-applications-metier-interfaces-livewire',
                'laravel-applications-metier-droits-tests',
                'filament-backoffice-metier-ressources-metier',
                'api-rest-laravel-securisee-authentification-policies',
                'mysql-modelisation-performance-index-plans-execution',
                'interfaces-accessibles-tailwind-composants-accessibles',
                'tests-pest-ci-cd-laravel-regressions-securite',
            ])
            ->get()
            ->keyBy('slug');

        $moduleEvidence = [
            'laravel-applications-metier-modele-domaine' => ['PHP', 'Laravel', 'MySQL', 'SQL'],
            'laravel-applications-metier-interfaces-livewire' => ['Livewire', 'Tailwind CSS', 'Alpine.js', 'Accessibilité web'],
            'laravel-applications-metier-droits-tests' => ['Laravel', 'Pest', 'PHP'],
            'filament-backoffice-metier-ressources-metier' => ['FilamentPHP', 'Laravel', 'MySQL'],
            'api-rest-laravel-securisee-authentification-policies' => ['Laravel', 'Laravel Sanctum', 'API REST'],
            'mysql-modelisation-performance-index-plans-execution' => ['MySQL', 'SQL'],
            'interfaces-accessibles-tailwind-composants-accessibles' => ['Tailwind CSS', 'Accessibilité web', 'JavaScript'],
            'tests-pest-ci-cd-laravel-regressions-securite' => ['Pest', 'PHPUnit', 'Laravel'],
        ];

        foreach ($moduleEvidence as $slug => $skillNames) {
            $module = $modules->get($slug);

            if (! $module) {
                $this->command?->warn("Module de preuve manquant : {$slug}.");

                continue;
            }

            $module->skills()->syncWithoutDetaching($this->existingSkillIds($skillIds, $skillNames));
        }

        $this->command?->info('Les compétences sont reliées aux projets et exercices qui les illustrent.');
    }

    /**
     * @param  Collection<string, int>  $skillIds
     * @param  list<string>  $skillNames
     * @return list<int>
     */
    private function existingSkillIds(Collection $skillIds, array $skillNames): array
    {
        return collect($skillNames)
            ->map(fn (string $name): ?int => $skillIds->get($name))
            ->filter(fn (?int $id): bool => $id !== null)
            ->map(fn (int $id): int => $id)
            ->values()
            ->all();
    }
}
