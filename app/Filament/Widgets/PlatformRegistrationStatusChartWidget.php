<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithDashboardFilters;
use App\Models\FormationRegistration;
use Filament\Widgets\ChartWidget;

class PlatformRegistrationStatusChartWidget extends ChartWidget
{
    use InteractsWithDashboardFilters;

    protected ?string $maxHeight = '18rem';

    protected ?string $heading = 'Statut des inscriptions';

    protected static ?int $sort = 4;

    protected function getData(): array
    {
        $statuses = FormationRegistration::statusOptions();
        $query = $this->applyDateRange(FormationRegistration::query());

        if (($paymentStatus = $this->paymentStatusFilter()) !== null) {
            $query->where('payment_status', $paymentStatus);
        }

        $counts = $query
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return [
            'datasets' => [
                [
                    'data' => array_map(fn (string $status): int => (int) ($counts[$status] ?? 0), array_keys($statuses)),
                    'backgroundColor' => ['#f59e0b', '#0f8a63', '#f87171', '#38bdf8', '#94a3b8'],
                    'borderWidth' => 0,
                    'hoverOffset' => 6,
                ],
            ],
            'labels' => array_values($statuses),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): array
    {
        return [
            'animation' => ['duration' => 300, 'easing' => 'easeOutQuart'],
            'responsive' => true,
            'maintainAspectRatio' => false,
            'cutout' => '72%',
            'layout' => ['padding' => ['top' => 10, 'right' => 12, 'bottom' => 6, 'left' => 12]],
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                    'labels' => ['usePointStyle' => true, 'boxWidth' => 8, 'padding' => 18],
                ],
            ],
        ];
    }
}
