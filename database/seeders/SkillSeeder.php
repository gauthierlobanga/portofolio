<?php

namespace Database\Seeders;

use App\Models\Skill;
use App\Models\SkillCategory;
use Illuminate\Database\Seeder;

class SkillSeeder extends Seeder
{
    public function run(): void
    {
        $categories = SkillCategory::query()->get()->keyBy('name');
        $skills = [
            ['name' => 'PHP', 'level' => 92, 'category' => 'Langages de programmation'],
            ['name' => 'JavaScript', 'level' => 82, 'category' => 'Langages de programmation'],
            ['name' => 'TypeScript', 'level' => 72, 'category' => 'Langages de programmation'],
            ['name' => 'SQL', 'level' => 86, 'category' => 'Langages de programmation'],
            ['name' => 'Laravel', 'level' => 94, 'category' => 'Frameworks Backend'],
            ['name' => 'Livewire', 'level' => 90, 'category' => 'Frameworks Backend'],
            ['name' => 'Symfony', 'level' => 62, 'category' => 'Frameworks Backend'],
            ['name' => 'FilamentPHP', 'level' => 89, 'category' => 'Panneaux d\'administration'],
            ['name' => 'React', 'level' => 76, 'category' => 'Frameworks Frontend'],
            ['name' => 'Inertia.js', 'level' => 78, 'category' => 'Frameworks Frontend'],
            ['name' => 'Alpine.js', 'level' => 82, 'category' => 'Frameworks Frontend'],
            ['name' => 'Tailwind CSS', 'level' => 90, 'category' => 'Frameworks Frontend'],
            ['name' => 'Accessibilité web', 'level' => 76, 'category' => 'Frameworks Frontend'],
            ['name' => 'MySQL', 'level' => 86, 'category' => 'Bases de données'],
            ['name' => 'PostgreSQL', 'level' => 74, 'category' => 'Bases de données'],
            ['name' => 'Redis', 'level' => 65, 'category' => 'Bases de données'],
            ['name' => 'API REST', 'level' => 88, 'category' => 'APIs & Intégrations'],
            ['name' => 'Laravel Sanctum', 'level' => 82, 'category' => 'APIs & Intégrations'],
            ['name' => 'OpenAPI', 'level' => 73, 'category' => 'APIs & Intégrations'],
            ['name' => 'Git', 'level' => 88, 'category' => 'Outils de développement'],
            ['name' => 'VS Code', 'level' => 92, 'category' => 'Outils de développement'],
            ['name' => 'Docker', 'level' => 76, 'category' => 'Conteneurisation & DevOps'],
            ['name' => 'GitHub Actions', 'level' => 72, 'category' => 'Versioning & Collaboration'],
            ['name' => 'Pest', 'level' => 82, 'category' => 'Tests & qualité'],
            ['name' => 'PHPUnit', 'level' => 72, 'category' => 'Tests & qualité'],
            ['name' => 'Excel', 'level' => 82, 'category' => 'Suite Microsoft Office'],
            ['name' => 'Power BI', 'level' => 68, 'category' => 'Business Intelligence'],
            ['name' => 'UML', 'level' => 78, 'category' => 'Modélisation UML & Merise'],
            ['name' => 'Merise', 'level' => 72, 'category' => 'Modélisation UML & Merise'],
            ['name' => 'WordPress', 'level' => 62, 'category' => 'CMS & E‑commerce'],
        ];

        foreach ($skills as $data) {
            $category = $categories->get($data['category']);

            if (! $category) {
                $this->command?->warn("Catégorie de compétence manquante : {$data['category']}.");

                continue;
            }

            Skill::query()->updateOrCreate(
                ['name' => $data['name']],
                [
                    'level' => $data['level'],
                    'category' => $category->name,
                    'skill_category_id' => $category->getKey(),
                ],
            );
        }

        $this->command?->info('Les compétences sont à jour et classées par domaine.');
    }
}
