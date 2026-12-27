<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithDashboardFilters;
use App\Models\Post;
use App\Models\PostCategory;
use Filament\Widgets\ChartWidget;
use Illuminate\Database\Eloquent\Builder;

class PlatformPostCategoryPieChartWidget extends ChartWidget
{
    use InteractsWithDashboardFilters;

    protected ?string $maxHeight = '18rem';

    protected ?string $heading = 'Articles par catégorie';

    protected static ?int $sort = 6;

    protected function getData(): array
    {
        $categories = PostCategory::actifs()
            ->withCount([
                'posts' => fn (Builder $query): Builder => $this->applyDateRange(
                    $query->where('status', Post::STATUS_PUBLISHED),
                    'posts.published_at',
                ),
            ])
            ->orderByDesc('posts_count')
            ->get()
            ->filter(fn (PostCategory $category): bool => $category->posts_count > 0)
            ->values();

        $topCategories = $categories->take(5);
        $otherCategoryCount = (int) $categories->skip(5)->sum('posts_count');

        $labels = $topCategories->pluck('nom')->all();
        $data = $topCategories->pluck('posts_count')->map(fn (mixed $count): int => (int) $count)->all();

        if ($otherCategoryCount > 0) {
            $labels[] = 'Autres';
            $data[] = $otherCategoryCount;
        }

        if ($labels === []) {
            $labels = ['Aucun article publié'];
            $data = [0];
        }

        return [
            'datasets' => [[
                'data' => $data,
                'backgroundColor' => ['#f59e0b', '#3b82f6', '#10b981', '#ef4444', '#8b5cf6', '#64748b'],
                'borderWidth' => 0,
                'hoverOffset' => 7,
            ]],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'pie';
    }

    protected function getOptions(): array
    {
        return [
            'animation' => ['duration' => 300, 'easing' => 'easeOutQuart'],
            'responsive' => true,
            'maintainAspectRatio' => false,
            'layout' => ['padding' => ['top' => 10, 'right' => 12, 'bottom' => 6, 'left' => 12]],
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                    'labels' => ['usePointStyle' => true, 'boxWidth' => 7, 'padding' => 13],
                ],
            ],
        ];
    }
}
