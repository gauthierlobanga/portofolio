<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithDashboardFilters;
use App\Models\Announcement;
use App\Models\Media;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSend;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Project;
use App\Models\Service;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PlatformContentStatsWidget extends StatsOverviewWidget
{
    use InteractsWithDashboardFilters;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        return [
            Stat::make('Articles publiés', $this->applyDateRange(Post::published(), 'published_at')->count())
                ->description(__('Publications sur la période'))
                ->color('primary'),
            Stat::make('Services', $this->applyDateRange(Service::active())->count())
                ->description(__('Services créés sur la période'))
                ->color('info'),
            Stat::make('Projets', $this->applyDateRange(Project::active())->count())
                ->description(__('Projets créés sur la période'))
                ->color('success'),
            Stat::make('Annonces', $this->applyDateRange(Announcement::active())->count())
                ->description(__('Annonces créées sur la période'))
                ->color('warning'),
            Stat::make(
                'Campagnes en attente',
                NewsletterCampaign::query()
                    ->whereIn('status', [NewsletterCampaign::STATUS_BROUILLON, NewsletterCampaign::STATUS_PROGRAMME])
                    ->count(),
            )
                ->description(__('Brouillons ou campagnes programmées'))
                ->color('info'),
            Stat::make('Catégories blog', $this->applyDateRange(PostCategory::actifs())->count())
                ->description(__('Catégories créées sur la période'))
                ->color('primary'),
            Stat::make('Médias', $this->applyDateRange(Media::query())->count())
                ->description(__('Fichiers ajoutés sur la période'))
                ->color('gray'),
            Stat::make('Envois newsletter', $this->applyDateRange(NewsletterSend::query())->count())
                ->description(__('Envois réalisés sur la période'))
                ->color('success'),
        ];
    }

    protected function getColumns(): int|array
    {
        return [
            'default' => 1,
            'sm' => 2,
            'xl' => 4,
        ];
    }
}
