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
                    'borderRadius' => 6,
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
}
