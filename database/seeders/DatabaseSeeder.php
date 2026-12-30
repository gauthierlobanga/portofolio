<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with real, idempotent production data only.
     * No fake/random records, test users, or synthetic engagement metrics.
     */
    public function run(): void
    {
        $this->call([
            // Socle de référence et compte administrateur (via variables d'environnement)
            WorldSeeder::class,
            CampusInstitutionSeeder::class,
            CreateAdminUserSeeder::class,

            // Contenus éditoriaux et pages institutionnelles
            LegalPagesSeeder::class,
            FaqSeeder::class,
            BlogCategorySeeder::class,
            PostSeeder::class,

            // Compétences, offres et projets
            SkillCategorySeeder::class,
            SkillSeeder::class,
            ProjectSeeder::class,
            PlanAbonnementSeeder::class,

            // Catalogue de formations (parcours, modules gratuits/payants, contenus complets, évaluations et tests d'admission)
            FormationCategorySeeder::class,
            FormationSeeder::class,
            FormationModuleSeeder::class,
            FormationCurriculumContentSeeder::class,
            Mysql8CompleteFormationSeeder::class,
            FormationAssessmentSeeder::class,
            FormationAdmissionTestSeeder::class,
            SpecializedFormationsSeeder::class,
            InPersonFormationSeeder::class,
            SkillEvidenceSeeder::class,
            CampusGroupSeeder::class,

            // Concours et récompenses
            CompetitionSeeder::class,
            RewardCatalogSeeder::class,
        ]);
    }
}
