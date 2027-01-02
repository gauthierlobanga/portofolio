<?php

namespace App\Services;

use App\Settings\ProjectEstimateSettings;

final class ProjectEstimatorService
{
    /**
     * @return array<string, array{label: string, description: string, base_min: int, base_max: int, weeks: int}>
     */
    public function projectTypes(): array
    {
        return app(ProjectEstimateSettings::class)->project_types ?: ProjectEstimateSettings::PROJECT_TYPES;
    }

    /**
     * @return array<string, array{label: string, multiplier: float, duration_multiplier?: float}>
     */
    public function timelines(): array
    {
        return app(ProjectEstimateSettings::class)->timelines ?: ProjectEstimateSettings::TIMELINES;
    }

    /**
     * @return array<string, array{label: string, cost: int, weeks: int}>
     */
    public function addOnOptions(): array
    {
        return app(ProjectEstimateSettings::class)->options ?: ProjectEstimateSettings::OPTIONS;
    }

    /**
     * @param  array<int, string>  $selectedOptions
     * @return array{min_usd: int, max_usd: int, estimated_weeks: int, original_min_usd?: int, original_max_usd?: int, promotion_percent?: int}
     */
    public function estimate(string $projectType, string $timeline, array $selectedOptions = []): array
    {
        $types = $this->projectTypes();
        $timelines = $this->timelines();
        $addOns = $this->addOnOptions();
        $type = $types[$projectType] ?? $types['web_saas'];
        $selectedTimeline = $timelines[$timeline] ?? $timelines['standard'];

        return $this->calculate($type, $selectedTimeline, $addOns, $selectedOptions, app(ProjectEstimateSettings::class)->promotion_percent, $timeline);
    }

    /**
     * @param  array<string, mixed>  $type
     * @param  array<string, mixed>  $timeline
     * @param  array<string, array<string, mixed>>  $addOns
     * @param  array<int, string>  $selectedOptions
     * @return array{min_usd: int, max_usd: int, estimated_weeks: int, original_min_usd?: int, original_max_usd?: int, promotion_percent?: int}
     */
    public function calculate(array $type, array $timeline, array $addOns, array $selectedOptions, int $promotion, string $timelineKey = 'standard'): array
    {
        $multiplier = (float) ($timeline['multiplier'] ?? 1);
        $addOnCost = 0;
        $addOnWeeks = 0;

        foreach (array_unique($selectedOptions) as $optionKey) {
            if (isset($addOns[$optionKey])) {
                $addOnCost += (int) ($addOns[$optionKey]['cost'] ?? 0);
                $addOnWeeks += (int) ($addOns[$optionKey]['weeks'] ?? 0);
            }
        }

        $minUsd = (int) (round((((int) $type['base_min'] + $addOnCost) * $multiplier) / 50) * 50);
        $maxUsd = (int) (round((((int) $type['base_max'] + $addOnCost) * $multiplier) / 50) * 50);
        $baseWeeks = (int) $type['weeks'] + $addOnWeeks;
        $durationMultiplier = (float) ($timeline['duration_multiplier'] ?? ($timelineKey === 'accelerated' ? 0.75 : 1.0));
        $estimatedWeeks = max(1, (int) ceil($baseWeeks * $durationMultiplier));
        $estimate = ['min_usd' => $minUsd, 'max_usd' => max($minUsd, $maxUsd), 'estimated_weeks' => $estimatedWeeks];
        $promotion = min(100, max(0, $promotion));

        if ($promotion > 0) {
            $estimate['original_min_usd'] = $estimate['min_usd'];
            $estimate['original_max_usd'] = $estimate['max_usd'];
            $estimate['promotion_percent'] = $promotion;
            $estimate['min_usd'] = (int) round($estimate['min_usd'] * (100 - $promotion) / 100);
            $estimate['max_usd'] = (int) round($estimate['max_usd'] * (100 - $promotion) / 100);
        }

        return $estimate;
    }
}
