<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with real, idempotent production data only.
     * No fake/random records, test users, or synthetic engagement metrics.
     */
    public function run(): void
    {
        if (
            ! User::query()->exists()
            && (blank(config('services.bootstrap_admin.email')) || blank(config('services.bootstrap_admin.password')))
        ) {
            throw new RuntimeException('Configurez GAUDEV_ADMIN_EMAIL et GAUDEV_ADMIN_PASSWORD avant de lancer le seeding complet.');
        }

        $this->call([
            // Le compte doit exister avant les contenus qui lui attribuent les enregistrements.
            CreateAdminUserSeeder::class,

            // Socle de référence
            WorldSeeder::class,
            CampusInstitutionSeeder::class,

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
