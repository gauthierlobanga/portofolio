<?php

namespace App\Filament\Pages;

use App\Actions\Analytics\BuildGoogleSearchConsoleReport;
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

    public string $eventFilter = 'all';

    public string $eventSearch = '';

    public string $failedEventSearch = '';

    public string $searchConsoleDimension = 'queries';

    public int $eventLimit = 24;

    public bool $autoRefresh = true;

    public int $refreshCounter = 0;

    private BuildPortfolioAnalyticsDashboard $buildDashboard;

    public function boot(BuildPortfolioAnalyticsDashboard $buildDashboard): void
    {
        $this->buildDashboard = $buildDashboard;
    }

    public static function canAccess(): bool
    {
        $viewer = auth()->user();

        return $viewer instanceof User
            && $viewer->is_active
            && $viewer->hasRole('super_admin');
    }

    public function updatedPeriod(): void
    {
        if (! in_array($this->period, ['24h', '7d', '30d', '90d'], true)) {
            $this->period = '30d';
        }

        $this->eventLimit = 24;
    }

    public function updatedEventFilter(): void
    {
        $this->eventLimit = 24;
    }

    public function updatedEventSearch(): void
    {
        $this->eventSearch = mb_substr(trim($this->eventSearch), 0, 80);
        $this->eventLimit = 24;
    }

    public function updatedFailedEventSearch(): void
    {
        $this->failedEventSearch = mb_substr(trim($this->failedEventSearch), 0, 80);
    }

    public function selectSearchConsoleDimension(string $dimension): void
    {
        if (in_array($dimension, ['queries', 'pages', 'countries', 'devices', 'appearance', 'days'], true)) {
            $this->searchConsoleDimension = $dimension;
        }
    }

    public function loadMoreEvents(): void
    {
        $this->eventLimit = min($this->eventLimit + 24, 120);
    }

    public function toggleAutoRefresh(): void
    {
        $this->autoRefresh = ! $this->autoRefresh;
    }

    public function refreshIfEnabled(): void
    {
        if ($this->autoRefresh) {
            $this->refreshCounter++;
        }
    }

    public function refreshNow(): void
    {
        $this->refreshCounter++;
    }

    public function exportEvents(): mixed
    {
        $viewer = auth()->user();

        abort_unless(
            $viewer instanceof User
                && $viewer->is_active
                    && $viewer->hasRole('super_admin'),
            403,
        );

        return $this->buildDashboard->exportCsv(
            $viewer,
            $this->period,
            $this->eventFilter,
            $this->eventSearch,
        );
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

        $data = ($this->buildDashboard)(
            $viewer,
            $this->period,
            $this->eventFilter,
            $this->eventSearch,
            $this->eventLimit,
            $this->failedEventSearch,
        );

        $data['searchConsole'] = app(BuildGoogleSearchConsoleReport::class)($this->period);

        return $data;
    }
}
