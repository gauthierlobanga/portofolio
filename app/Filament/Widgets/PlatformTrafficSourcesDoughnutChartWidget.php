<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithDashboardFilters;
use App\Models\PortfolioAnalyticsEvent;
use Filament\Widgets\ChartWidget;

class PlatformTrafficSourcesDoughnutChartWidget extends ChartWidget
{
    use InteractsWithDashboardFilters;

    protected ?string $maxHeight = '18rem';

    protected ?string $heading = 'Sources de trafic';

    protected static ?int $sort = 7;

    protected function getData(): array
    {
        $sourceCounts = $this->applyDateRange(
            PortfolioAnalyticsEvent::query()->where('event', 'page_view'),
        )
            ->selectRaw("CASE traffic_source WHEN 'direct' THEN 'Direct' WHEN 'search' THEN 'Recherche' WHEN 'social' THEN 'Réseaux sociaux' ELSE 'Autres sites' END as source, COUNT(*) as aggregate")
            ->groupBy('source')
            ->pluck('aggregate', 'source');

        $labels = ['Direct', 'Recherche', 'Réseaux sociaux', 'Autres sites'];
        $data = array_map(fn (string $source): int => (int) ($sourceCounts[$source] ?? 0), $labels);
        $colors = ['#f59e0b', '#3b82f6', '#ef4444', '#10b981'];

        if (array_sum($data) === 0) {
            $labels = ['Aucune visite'];
            $data = [0];
            $colors = ['#64748b'];
        }

        return [
            'datasets' => [[
                'data' => $data,
                'backgroundColor' => $colors,
                'borderWidth' => 0,
                'hoverOffset' => 7,
            ]],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): array
    {
        return [
            'animation' => ['duration' => 300, 'easing' => 'easeOutQuart'],
            'responsive' => true,
            'maintainAspectRatio' => false,
            'cutout' => '68%',
            'layout' => ['padding' => ['top' => 10, 'right' => 12, 'bottom' => 6, 'left' => 12]],
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                    'labels' => ['usePointStyle' => true, 'boxWidth' => 8, 'padding' => 14],
                ],
            ],
        ];
    }
}
