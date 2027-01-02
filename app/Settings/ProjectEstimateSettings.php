<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class ProjectEstimateSettings extends Settings
{
    public const PROJECT_TYPES = [
        'web_saas' => ['label' => 'Application Web / SaaS sur-mesure', 'description' => 'Architecture Laravel, espace client, authentification et back-office complet.', 'base_min' => 2500, 'base_max' => 5500, 'weeks' => 6],
        'elearning_platform' => ['label' => 'Plateforme E-learning & Académie', 'description' => 'Modules vidéo, évaluations auto-corrigées, certificats QR et paiements.', 'base_min' => 3000, 'base_max' => 6500, 'weeks' => 8],
        'ai_automation' => ['label' => 'Intégration IA & Automatisations', 'description' => 'Assistant RAG/recherche sémantique, workflows et génération structurée.', 'base_min' => 1500, 'base_max' => 3500, 'weeks' => 4],
        'audit_rescue' => ['label' => 'Audit technique, Sécurité & Refactoring', 'description' => 'Reprise de projet existant, couverture de tests et optimisation SQL/Vite.', 'base_min' => 900, 'base_max' => 2200, 'weeks' => 2],
        'tech_recruitment' => ['label' => 'Recrutement / Renfort Senior Full-Stack', 'description' => 'Accompagnement technique dédié en mission mensuelle ou intégration d’équipe.', 'base_min' => 2000, 'base_max' => 4200, 'weeks' => 4],
    ];

    public const TIMELINES = [
        'standard' => ['label' => 'Standard (cadence optimale)', 'multiplier' => 1.0, 'duration_multiplier' => 1.0],
        'accelerated' => ['label' => 'Accéléré (livraison prioritaire)', 'multiplier' => 1.25, 'duration_multiplier' => 0.75],
        'retainer' => ['label' => 'Accompagnement progressif / par sprints', 'multiplier' => 0.9, 'duration_multiplier' => 1.0],
    ];

    public const OPTIONS = [
        'payments_rdc_stripe' => ['label' => 'Paiements Mobile Money RDC + Stripe', 'cost' => 650, 'weeks' => 1],
        'filament_admin' => ['label' => 'Back-office Filament sur-mesure', 'cost' => 700, 'weeks' => 1],
        'automated_tests' => ['label' => 'Suite de tests Pest & CI/CD', 'cost' => 500, 'weeks' => 1],
        'team_training' => ['label' => 'Formation & passation équipe', 'cost' => 450, 'weeks' => 1],
    ];

    public string $hero_badge = 'Studio disponible · réponse sous 24 h ouvrées';

    public string $hero_title = 'Travaillons ensemble';

    public string $hero_accent = 'sur votre solution sur mesure.';

    public string $hero_description = 'Composez votre projet web, SaaS, e-learning ou IA, obtenez une fourchette budgétaire immédiate et réservez votre appel de cadrage avec Gauthier Lobanga.';

    /** @phpstan-var array<string, array{label: string, description: string, base_min: int, base_max: int, weeks: int}> */
    public array $project_types = self::PROJECT_TYPES;

    /** @phpstan-var array<string, array{label: string, multiplier: float, duration_multiplier: float}> */
    public array $timelines = self::TIMELINES;

    /** @phpstan-var array<string, array{label: string, cost: int, weeks: int}> */
    public array $options = self::OPTIONS;

    public int $promotion_percent = 0;

    public static function group(): string
    {
        return 'project_estimate';
    }
}
