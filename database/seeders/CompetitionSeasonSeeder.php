<?php

namespace Database\Seeders;

use App\Models\CompetitionSeason;
use App\Models\User;
use Illuminate\Database\Seeder;

class CompetitionSeasonSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $creatorId = User::query()
            ->where('email', 'gauthierlobanga914@gmail.com')
            ->value('id');
        $year = now()->year;

        CompetitionSeason::query()->updateOrCreate(
            ['slug' => 'gaudev-saison-'.$year],
            [
                'title' => 'Saison Gaudev '.$year,
                'description' => 'Une saison de défis, de projets et de compétitions pour mesurer ses compétences, apprendre avec la communauté et valoriser des réalisations vérifiables.',
                'starts_at' => now()->subMonth()->startOfMonth(),
                'ends_at' => now()->addMonths(4)->endOfMonth(),
                'status' => 'active',
                'created_by' => $creatorId,
            ],
        );

        CompetitionSeason::query()->updateOrCreate(
            ['slug' => 'gaudev-saison-'.($year + 1)],
            [
                'title' => 'Saison Gaudev '.($year + 1),
                'description' => 'Calendrier prévisionnel des prochains concours Gaudev. Les inscriptions seront ouvertes à la publication de chaque épreuve.',
                'starts_at' => now()->addMonths(5)->startOfMonth(),
                'ends_at' => now()->addMonths(10)->endOfMonth(),
                'status' => 'upcoming',
                'created_by' => $creatorId,
            ],
        );

        $this->command?->info('Les saisons de concours Gaudev sont prêtes.');
    }
}
