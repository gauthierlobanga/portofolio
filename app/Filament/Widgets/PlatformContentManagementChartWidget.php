<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithDashboardFilters;
use App\Models\Announcement;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use Filament\Widgets\ChartWidget;

class PlatformContentManagementChartWidget extends ChartWidget
{
    use InteractsWithDashboardFilters;

    protected ?string $maxHeight = '18rem';

    protected ?string $heading = 'Répartition des contenus';

    protected static ?int $sort = 5;

    protected function getData(): array
    {
        $posts = $this->applyDateRange(Post::query())->count();
        $services = $this->applyDateRange(Service::query())->count();
        $projects = $this->applyDateRange(Project::query())->count();
        $announcements = $this->applyDateRange(Announcement::query())->count();

        return [
            'datasets' => [
                [
                    'label' => __('Contenus'),
                    'data' => [$posts, $services, $projects, $announcements],
                    'backgroundColor' => ['#f59e0b', '#3b82f6', '#10b981', '#8b5cf6'],
                    'borderRadius' => 0,
                    'showPercentageLabels' => true,
                ],
            ],
            'labels' => [
                __('Articles'),
                __('Services'),
                __('Projets'),
                __('Annonces'),
            ],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'animation' => ['duration' => 280, 'easing' => 'easeOutQuart'],
            'responsive' => true,
            'maintainAspectRatio' => false,
            'layout' => ['padding' => ['top' => 14, 'right' => 10]],
            'plugins' => [
                'legend' => ['display' => false],
            ],
            'scales' => [
                'x' => ['grid' => ['display' => false], 'border' => ['display' => false]],
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => ['precision' => 0, 'font' => ['size' => 9]],
                    'grid' => ['display' => false],
                    'border' => ['display' => false],
                ],
            ],
        ];
    }
}
