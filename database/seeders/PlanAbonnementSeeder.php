<?php

namespace Database\Seeders;

use App\Models\PlanAbonnement;
use Illuminate\Database\Seeder;

class PlanAbonnementSeeder extends Seeder
{
    public function run(): void
    {
        PlanAbonnement::query()->updateOrCreate(
            ['slug' => 'premium-mensuel'],
            [
                'name' => 'Pass Premium Mensuel',
                'tagline' => 'Accès illimité mois par mois',
                'description' => 'Suivez toutes les formations payantes et gratuites, les modules avancés, les projets et les certificats sans blocage.',
                'billing_cycle' => PlanAbonnement::CYCLE_MONTHLY,
                'price' => 29.00,
                'currency' => 'USD',
                'discount_percent' => 0,
                'badge_label' => 'Flexible',
                'features' => [
                    'Accès complet à toutes les formations actives',
                    'Déblocage automatique des modules payants',
                    'Téléchargement des supports PDF officiels',
                    'Correction des évaluations & certificats vérifiables',
                ],
                'is_featured' => false,
                'is_active' => true,
                'sort_order' => 1,
            ],
        );

        PlanAbonnement::query()->updateOrCreate(
            ['slug' => 'premium-semestriel'],
            [
                'name' => 'Pass Premium Semestriel',
                'tagline' => 'Accès illimité pendant 6 mois',
                'description' => 'Profitez de six mois d’accès illimité aux formations, modules, projets et supports GauDev.',
                'billing_cycle' => PlanAbonnement::CYCLE_SEMIANNUAL,
                'price' => 174.00,
                'currency' => 'USD',
                'discount_percent' => 0,
                'badge_label' => '6 mois',
                'features' => [
                    'Accès complet à toutes les formations actives',
                    'Déblocage automatique des modules payants',
                    'Téléchargement des supports PDF officiels',
                    'Correction des évaluations & certificats vérifiables',
                ],
                'is_featured' => false,
                'is_active' => true,
                'sort_order' => 2,
            ],
        );

        PlanAbonnement::query()->updateOrCreate(
            ['slug' => 'premium-annuel'],
            [
                'name' => 'Pass Premium Annuel',
                'tagline' => 'Meilleure valeur pour toute l’année',
                'description' => 'Profitez de 12 mois d’accès illimité à l’ensemble du catalogue GauDev avec 30 % d’économie immédiate.',
                'billing_cycle' => PlanAbonnement::CYCLE_YEARLY,
                'price' => 240.00,
                'currency' => 'USD',
                'discount_percent' => 30,
                'badge_label' => 'Recommandé · -30 %',
                'features' => [
                    'Toutes les formations & nouveaux parcours pendant 365 jours',
                    'Accès prioritaire aux examens finaux & certificats',
                    'Tous les supports PDF & ressources projets inclus',
                    'Multiplicateur de récompenses GauDev Rewards',
                ],
                'is_featured' => true,
                'is_active' => true,
                'sort_order' => 3,
            ],
        );
    }
}
