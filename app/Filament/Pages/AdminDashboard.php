<?php

namespace App\Filament\Pages;

use App\Enums\NavigationGroup;
use App\Filament\Widgets\PlatformAssessmentRadarChartWidget;
use App\Filament\Widgets\PlatformBlogPostsTrendChartWidget;
use App\Filament\Widgets\PlatformContactInboxTableWidget;
use App\Filament\Widgets\PlatformContentManagementChartWidget;
use App\Filament\Widgets\PlatformContentPerformancePolarAreaChartWidget;
use App\Filament\Widgets\PlatformContentStatsWidget;
use App\Filament\Widgets\PlatformLearningManagementChartWidget;
use App\Filament\Widgets\PlatformOverviewStatsWidget;
use App\Filament\Widgets\PlatformPendingRegistrationsTableWidget;
use App\Filament\Widgets\PlatformPostCategoryPieChartWidget;
use App\Filament\Widgets\PlatformProjectSubmissionsTableWidget;
use App\Filament\Widgets\PlatformRegistrationPaymentStatusChartWidget;
use App\Filament\Widgets\PlatformRegistrationsByMonthChartWidget;
use App\Filament\Widgets\PlatformRegistrationStatusChartWidget;
use App\Filament\Widgets\PlatformRevenueTrendChartWidget;
use App\Filament\Widgets\PlatformTrafficSourcesDoughnutChartWidget;
use App\Filament\Widgets\PlatformTrendChartWidget;
use App\Models\FormationRegistration;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class AdminDashboard extends Dashboard
{
    use HasFiltersForm;

    protected static ?string $title = 'Vue d’ensemble de la plateforme';

    protected static ?string $navigationLabel = 'Vue d’ensemble';

    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Pilotage;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?int $navigationSort = 1;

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

    /** @return array<class-string> */
    public function getWidgets(): array
    {
        return [
            PlatformOverviewStatsWidget::class,
            PlatformContentStatsWidget::class,
            PlatformTrendChartWidget::class,
            PlatformRegistrationStatusChartWidget::class,
            PlatformContentManagementChartWidget::class,
            PlatformPostCategoryPieChartWidget::class,
            PlatformTrafficSourcesDoughnutChartWidget::class,
            PlatformContentPerformancePolarAreaChartWidget::class,
            PlatformBlogPostsTrendChartWidget::class,
            PlatformAssessmentRadarChartWidget::class,
            PlatformLearningManagementChartWidget::class,
            PlatformRevenueTrendChartWidget::class,
            PlatformRegistrationsByMonthChartWidget::class,
            PlatformRegistrationPaymentStatusChartWidget::class,
            PlatformPendingRegistrationsTableWidget::class,
            PlatformProjectSubmissionsTableWidget::class,
            PlatformContactInboxTableWidget::class,
        ];
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Filtres de la période'))
                ->schema([
                    Grid::make(3)
                        ->schema([
                            DatePicker::make('startDate')
                                ->label(__('Date de début'))
                                ->native(false),
                            DatePicker::make('endDate')
                                ->label(__('Date de fin'))
                                ->native(false),
                            Select::make('paymentStatus')
                                ->label(__('Statut du paiement'))
                                ->options([
                                    'all' => __('Tous les paiements'),
                                    FormationRegistration::PAYMENT_FREE => __('Gratuit'),
                                    FormationRegistration::PAYMENT_PENDING => __('En attente'),
                                    FormationRegistration::PAYMENT_PAID => __('Payé'),
                                    FormationRegistration::PAYMENT_FAILED => __('Échoué'),
                                    FormationRegistration::PAYMENT_REFUNDED => __('Remboursé'),
                                ])
                                ->default('all')
                                ->native(false),
                        ]),
                ])
                ->columnSpanFull(),
        ]);
    }

    public function getSubheading(): string
    {
        return __('Suivez les comptes, les formations, les paiements et les actions à traiter. Les données s’actualisent automatiquement.');
    }
}
