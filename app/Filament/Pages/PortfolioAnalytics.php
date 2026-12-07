<?php

namespace App\Filament\Pages;

use App\Actions\Analytics\BuildPortfolioAnalyticsDashboard;
use App\Enums\NavigationGroup;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class PortfolioAnalytics extends Page
{
    protected static ?string $title = 'Analytique du portfolio';

    protected static ?string $navigationLabel = 'Vue en direct';

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Pilotage;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.portfolio-analytics';

    public string $period = '30d';

    private BuildPortfolioAnalyticsDashboard $buildDashboard;

    public function boot(BuildPortfolioAnalyticsDashboard $buildDashboard): void
    {
        $this->buildDashboard = $buildDashboard;
    }

    /** @return array<Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('trainerDashboard')
                ->label(__('Dashboard formateur'))
                ->icon(Heroicon::OutlinedAcademicCap)
                ->color('gray')
                ->url(route('dashboard'))
                ->visible(fn (): bool => auth()->user()?->canAccessTrainerDashboard() ?? false),
        ];
    }

    protected function getViewData(): array
    {
        $viewer = auth()->user();

        abort_unless($viewer instanceof User, 403);

        return ($this->buildDashboard)($viewer, $this->period);
    }
}
