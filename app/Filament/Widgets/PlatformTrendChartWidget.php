<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithDashboardFilters;
use App\Models\Contact;
use App\Models\FormationRegistration;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;

class PlatformTrendChartWidget extends ChartWidget
{
    use InteractsWithDashboardFilters;

    protected ?string $maxHeight = '18rem';

    protected ?string $heading = 'Tendances de la plateforme';

    protected static ?int $sort = 3;

    protected function getData(): array
    {
        $months = $this->monthsWindow();

        $users = array_map(
            fn (CarbonImmutable $month): int => User::query()
                ->whereBetween('created_at', [$month->startOfMonth(), $month->endOfMonth()])
                ->count(),
            $months,
        );

        $registrations = array_map(
            fn (CarbonImmutable $month): int => FormationRegistration::query()
                ->whereBetween('created_at', [$month->startOfMonth(), $month->endOfMonth()])
                ->count(),
            $months,
        );

        $contacts = array_map(
            fn (CarbonImmutable $month): int => Contact::query()
                ->whereBetween('created_at', [$month->startOfMonth(), $month->endOfMonth()])
                ->count(),
            $months,
        );

        return [
            'datasets' => [
                [
                    'label' => __('Utilisateurs'),
                    'data' => $users,
                    'borderColor' => '#3b82f6',
                    'backgroundColor' => 'rgba(59, 130, 246, 0.12)',
                    'tension' => 0.35,
                    'fill' => true,
                    'showEndValueLabel' => true,
                ],
                [
                    'label' => __('Inscriptions'),
                    'data' => $registrations,
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.12)',
                    'tension' => 0.35,
                    'fill' => true,
                    'showEndValueLabel' => true,
                ],
                [
                    'label' => __('Contacts'),
                    'data' => $contacts,
                    'borderColor' => '#f59e0b',
                    'backgroundColor' => 'rgba(245, 158, 11, 0.1)',
                    'tension' => 0.35,
                    'fill' => false,
                    'showEndValueLabel' => true,
                ],
            ],
            'labels' => array_map(fn (CarbonImmutable $month): string => $month->format('m/Y'), $months),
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
                    'labels' => ['usePointStyle' => true, 'boxWidth' => 8, 'padding' => 18],
                ],
            ],
            'scales' => [
                'x' => [
                    'grid' => ['display' => false],
                    'border' => ['display' => false],
                ],
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => ['precision' => 0],
                    'grid' => ['display' => false],
                    'border' => ['display' => false],
                ],
            ],
        ];
    }
}
