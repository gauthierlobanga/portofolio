<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            CreateAdminUserSeeder::class,
            BlogCategorySeeder::class,
            SkillCategorySeeder::class,
            SkillSeeder::class,
            PlanAbonnementSeeder::class,
            // PostSeeder::class,
            // FaqSeeder::class,
            // TeamSeeder::class,
            // LegalPagesSeeder::class,
            // ServiceSeeder::class,
            // ProjectSeeder::class,
            FormationCategorySeeder::class,
            FormationSeeder::class,
            FormationModuleSeeder::class,
            FormationAssessmentSeeder::class,
            FormationQuestionSeeder::class,
            SkillEvidenceSeeder::class,
        ]);
    }
}
