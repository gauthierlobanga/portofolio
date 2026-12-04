<?php

namespace App\Filament\Pages;

use App\Actions\Analytics\BuildPortfolioAnalyticsDashboard;
use App\Models\User;
use Filament\Pages\Page;
use UnitEnum;

class PortfolioAnalytics extends Page
{
    protected static ?string $title = 'Analytique du portfolio';

    protected static ?string $navigationLabel = 'Vue en direct';

    protected static string|UnitEnum|null $navigationGroup = 'Pilotage';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.portfolio-analytics';

    public string $period = '30d';

    private BuildPortfolioAnalyticsDashboard $buildDashboard;

    public function boot(BuildPortfolioAnalyticsDashboard $buildDashboard): void
    {
        $this->buildDashboard = $buildDashboard;
    }

    protected function getViewData(): array
    {
        $viewer = auth()->user();

        abort_unless($viewer instanceof User, 403);

        return ($this->buildDashboard)($viewer, $this->period);
    }
}
