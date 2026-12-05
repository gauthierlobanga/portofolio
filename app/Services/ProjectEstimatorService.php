<?php

namespace App\Services;

final class ProjectEstimatorService
{
    /**
     * @return array<string, array{label: string, description: string, base_min: int, base_max: int, weeks: int}>
     */
    public function projectTypes(): array
    {
        return [
            'web_saas' => [
                'label' => __('Application Web / SaaS sur-mesure'),
                'description' => __('Architecture Laravel, espace client, authentification et back-office complet.'),
                'base_min' => 2500,
                'base_max' => 5500,
                'weeks' => 6,
            ],
            'elearning_platform' => [
                'label' => __('Plateforme E-learning & Académie'),
                'description' => __('Modules vidéo, évaluations auto-corrigées, certificats QR et paiements.'),
                'base_min' => 3000,
                'base_max' => 6500,
                'weeks' => 8,
            ],
            'ai_automation' => [
                'label' => __('Intégration IA & Automatisations'),
                'description' => __('Assistant RAG/recherche sémantique, workflows et génération structurée.'),
                'base_min' => 1500,
                'base_max' => 3500,
                'weeks' => 4,
            ],
            'audit_rescue' => [
                'label' => __('Audit technique, Sécurité & Refactoring'),
                'description' => __('Reprise de projet existant, couverture de tests et optimisation SQL/Vite.'),
                'base_min' => 900,
                'base_max' => 2200,
                'weeks' => 2,
            ],
            'tech_recruitment' => [
                'label' => __('Recrutement / Renfort Senior Full-Stack'),
                'description' => __('Accompagnement technique dédié en mission mensuelle ou intégration d’équipe.'),
                'base_min' => 2000,
                'base_max' => 4200,
                'weeks' => 4,
            ],
        ];
    }

    /**
     * @return array<string, array{label: string, multiplier: float}>
     */
    public function timelines(): array
    {
        return [
            'standard' => ['label' => __('Standard (cadence optimale)'), 'multiplier' => 1.0],
            'accelerated' => ['label' => __('Accéléré (livraison prioritaire)'), 'multiplier' => 1.25],
            'retainer' => ['label' => __('Accompagnement progressif / par sprints'), 'multiplier' => 0.9],
        ];
    }

    /**
     * @return array<string, array{label: string, cost: int, weeks: int}>
     */
    public function addOnOptions(): array
    {
        return [
            'payments_rdc_stripe' => ['label' => __('Paiements Mobile Money RDC + Stripe'), 'cost' => 650, 'weeks' => 1],
            'filament_admin' => ['label' => __('Back-office Filament sur-mesure'), 'cost' => 700, 'weeks' => 1],
            'automated_tests' => ['label' => __('Suite de tests Pest & CI/CD'), 'cost' => 500, 'weeks' => 1],
            'team_training' => ['label' => __('Formation & passation équipe'), 'cost' => 450, 'weeks' => 1],
        ];
    }

    /**
     * @param  array<int, string>  $selectedOptions
     * @return array{min_usd: int, max_usd: int, estimated_weeks: int}
     */
    public function estimate(string $projectType, string $timeline, array $selectedOptions = []): array
    {
        $types = $this->projectTypes();
        $timelines = $this->timelines();
        $addOns = $this->addOnOptions();

        $type = $types[$projectType] ?? $types['web_saas'];
        $multiplier = (float) (($timelines[$timeline] ?? $timelines['standard'])['multiplier']);

        $addOnCost = 0;
        $addOnWeeks = 0;

        foreach ($selectedOptions as $optionKey) {
            if (isset($addOns[$optionKey])) {
                $addOnCost += $addOns[$optionKey]['cost'];
                $addOnWeeks += $addOns[$optionKey]['weeks'];
            }
        }

        $minUsd = (int) (round((($type['base_min'] + $addOnCost) * $multiplier) / 50) * 50);
        $maxUsd = (int) (round((($type['base_max'] + $addOnCost) * $multiplier) / 50) * 50);

        $baseWeeks = $type['weeks'] + $addOnWeeks;
        $estimatedWeeks = $timeline === 'accelerated'
            ? max(1, (int) ceil($baseWeeks * 0.75))
            : $baseWeeks;

        return [
            'min_usd' => $minUsd,
            'max_usd' => max($minUsd, $maxUsd),
            'estimated_weeks' => $estimatedWeeks,
        ];
    }
}
