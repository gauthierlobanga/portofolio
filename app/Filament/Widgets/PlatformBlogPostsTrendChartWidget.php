<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithDashboardFilters;
use App\Models\Post;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;

class PlatformBlogPostsTrendChartWidget extends ChartWidget
{
    use InteractsWithDashboardFilters;

    protected ?string $maxHeight = '18rem';

    protected ?string $heading = 'Publications du blog';

    protected static ?int $sort = 9;

    protected function getData(): array
    {
        $months = $this->monthsWindow();

        $published = array_map(
            fn (CarbonImmutable $month): int => Post::published()
                ->whereBetween('published_at', [$month->startOfMonth(), $month->endOfMonth()])
                ->count(),
            $months,
        );

        return [
            'datasets' => [
                [
                    'label' => __('Articles publiés'),
                    'data' => $published,
                    'borderColor' => '#f59e0b',
                    'backgroundColor' => 'rgba(245, 158, 11, 0.14)',
                    'borderWidth' => 2,
                    'tension' => 0.35,
                    'fill' => true,
                    'showEndValueLabel' => true,
                ],
            ],
            'labels' => array_map(fn (CarbonImmutable $month): string => $month->translatedFormat('M Y'), $months),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'animation' => ['duration' => 300, 'easing' => 'easeOutQuart'],
            'responsive' => true,
            'maintainAspectRatio' => false,
            'layout' => ['padding' => ['top' => 18, 'right' => 18, 'left' => 4]],
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                    'labels' => ['usePointStyle' => true, 'boxWidth' => 8, 'padding' => 14],
                ],
            ],
            'scales' => [
                'x' => [
                    'grid' => ['display' => false],
                    'border' => ['display' => false],
                    'ticks' => ['maxRotation' => 0, 'font' => ['size' => 10]],
                ],
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => ['precision' => 0, 'font' => ['size' => 10]],
                    'grid' => ['display' => false],
                    'border' => ['display' => false],
                ],
            ],
        ];
    }
}
