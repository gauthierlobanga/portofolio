<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithDashboardFilters;
use App\Models\UserAssessmentAttempt;
use Filament\Widgets\ChartWidget;

class PlatformAssessmentRadarChartWidget extends ChartWidget
{
    use InteractsWithDashboardFilters;

    protected ?string $maxHeight = '18rem';

    protected ?string $heading = 'Taux de réussite par évaluation';

    protected static ?int $sort = 10;

    protected function getData(): array
    {
        $types = [
            'test_admission' => __('Admission'),
            'tp' => __('TP'),
            'td' => __('TD'),
            'examen' => __('Examen'),
        ];

        $attempts = $this->applyDateRange(
            UserAssessmentAttempt::query()
                ->with('assessment:id,type')
                ->whereIn('status', ['completed', 'graded']),
            'completed_at',
        )->get();

        $passRates = [];
        $averageScores = [];

        foreach (array_keys($types) as $type) {
            $byType = $attempts->filter(fn (UserAssessmentAttempt $attempt): bool => $attempt->assessment->type === $type);
            $total = $byType->count();

            $passRates[$type] = $total > 0
                ? round(($byType->where('passed', true)->count() / $total) * 100, 1)
                : 0;
            $averageScores[$type] = $total > 0
                ? round((float) $byType->avg('score'), 1)
                : 0;
        }

        return [
            'datasets' => [
                [
                    'label' => __('Taux de réussite (%)'),
                    'data' => array_map(fn (string $type): float => (float) ($passRates[$type] ?? 0), array_keys($types)),
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.14)',
                    'borderWidth' => 2,
                    'pointRadius' => 2,
                    'fill' => true,
                    'showValueLabels' => true,
                ],
                [
                    'label' => __('Score moyen (%)'),
                    'data' => array_map(fn (string $type): float => (float) ($averageScores[$type] ?? 0), array_keys($types)),
                    'borderColor' => '#3b82f6',
                    'backgroundColor' => 'rgba(59, 130, 246, 0.12)',
                    'borderWidth' => 2,
                    'pointRadius' => 2,
                    'fill' => true,
                    'showValueLabels' => true,
                ],
            ],
            'labels' => array_values($types),
        ];
    }

    protected function getType(): string
    {
        return 'radar';
    }

    protected function getOptions(): array
    {
        return [
            'animation' => ['duration' => 300, 'easing' => 'easeOutQuart'],
            'responsive' => true,
            'maintainAspectRatio' => false,
            'layout' => ['padding' => ['top' => 14, 'right' => 14, 'bottom' => 6, 'left' => 14]],
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                    'labels' => ['usePointStyle' => true, 'boxWidth' => 8, 'padding' => 14],
                ],
            ],
            'scales' => [
                'x' => [
                    'display' => false,
                    'grid' => ['display' => false],
                ],
                'y' => [
                    'display' => false,
                    'grid' => ['display' => false],
                ],
                'r' => [
                    'min' => 0,
                    'max' => 100,
                    'grid' => [
                        'display' => true,
                        'circular' => false,
                        'color' => 'rgba(148, 163, 184, 0.22)',
                    ],
                    'angleLines' => [
                        'display' => true,
                        'color' => 'rgba(148, 163, 184, 0.18)',
                    ],
                    'ticks' => ['display' => false, 'stepSize' => 25],
                    'pointLabels' => ['color' => '#94a3b8', 'font' => ['size' => 11]],
                ],
            ],
        ];
    }
}
