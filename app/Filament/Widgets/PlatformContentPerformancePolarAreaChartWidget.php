<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithDashboardFilters;
use App\Models\PortfolioAnalyticsEvent;
use Filament\Widgets\ChartWidget;

class PlatformContentPerformancePolarAreaChartWidget extends ChartWidget
{
    use InteractsWithDashboardFilters;

    protected ?string $maxHeight = '18rem';

    protected ?string $heading = 'Performance par type de contenu';

    protected static ?int $sort = 8;

    protected function getData(): array
    {
        $types = [
            'Formation' => __('Formations'),
            'Post' => __('Articles'),
            'Project' => __('Projets'),
            'Service' => __('Services'),
            'Announcement' => __('Annonces'),
        ];

        $views = $this->applyDateRange(
            PortfolioAnalyticsEvent::query()
                ->where('event', 'page_view')
                ->whereIn('subject_type', array_keys($types)),
        )
            ->selectRaw('subject_type as content_type, COUNT(*) as aggregate')
            ->groupBy('subject_type')
            ->pluck('aggregate', 'content_type');

        return [
            'datasets' => [[
                'label' => 'Pages vues',
                'data' => array_map(fn (string $type): int => (int) ($views[$type] ?? 0), array_keys($types)),
                'backgroundColor' => ['#f59e0b', '#3b82f6', '#ef4444', '#10b981', '#8b5cf6'],
                'borderWidth' => 0,
                'hoverOffset' => 7,
            ]],
            'labels' => array_values($types),
        ];
    }

    protected function getType(): string
    {
        return 'polarArea';
    }

    protected function getOptions(): array
    {
        return [
            'animation' => ['duration' => 300, 'easing' => 'easeOutQuart'],
            'responsive' => true,
            'maintainAspectRatio' => false,
            'layout' => ['padding' => ['top' => 12, 'right' => 12, 'bottom' => 6, 'left' => 12]],
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                    'labels' => ['usePointStyle' => true, 'boxWidth' => 8, 'padding' => 14],
                ],
            ],
            'scales' => [
                'r' => [
                    'grid' => ['display' => false],
                    'ticks' => ['display' => false],
                ],
            ],
        ];
    }
}
