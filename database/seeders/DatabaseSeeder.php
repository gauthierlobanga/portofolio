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
            CampusInstitutionSeeder::class,
            CreateAdminUserSeeder::class,
            BlogCategorySeeder::class,
            PostSeeder::class,
            FaqSeeder::class,
            SkillCategorySeeder::class,
            SkillSeeder::class,
            PlanAbonnementSeeder::class,
            LegalPagesSeeder::class,
            FormationCategorySeeder::class,
            FormationSeeder::class,
            FormationModuleSeeder::class,
            Mysql8CompleteFormationSeeder::class,
            FormationAssessmentSeeder::class,
            InPersonFormationSeeder::class,
            FormationQuestionSeeder::class,
            CompetitionSeeder::class,
            SkillEvidenceSeeder::class,
            RewardCatalogSeeder::class,
            SkillEvidenceSeeder::class,
            PlanAbonnementSeeder::class,
        ]);
    }
}
