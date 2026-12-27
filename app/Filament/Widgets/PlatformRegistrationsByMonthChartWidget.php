<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithDashboardFilters;
use App\Models\FormationRegistration;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;

class PlatformRegistrationsByMonthChartWidget extends ChartWidget
{
    use InteractsWithDashboardFilters;

    protected ?string $maxHeight = '18rem';

    protected ?string $heading = 'Inscriptions par mois';

    protected static ?int $sort = 13;

    protected function getData(): array
    {
        $months = $this->monthsWindow();
        $paymentStatus = $this->paymentStatusFilter();

        $counts = array_map(function (CarbonImmutable $month) use ($paymentStatus): int {
            $query = FormationRegistration::query()
                ->whereBetween('created_at', [$month->startOfMonth(), $month->endOfMonth()]);

            if ($paymentStatus !== null) {
                $query->where('payment_status', $paymentStatus);
            }

            return $query->count();
        }, $months);

        return [
            'datasets' => [
                [
                    'label' => __('Inscriptions'),
                    'data' => $counts,
                    'backgroundColor' => '#3b82f6',
                    'borderRadius' => 0,
                ],
            ],
            'labels' => array_map(fn (CarbonImmutable $month): string => $month->translatedFormat('M Y'), $months),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'animation' => ['duration' => 300, 'easing' => 'easeOutQuart'],
            'responsive' => true,
            'maintainAspectRatio' => false,
            'layout' => ['padding' => ['top' => 18, 'right' => 14, 'left' => 4]],
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                    'labels' => ['usePointStyle' => true, 'boxWidth' => 8, 'padding' => 14],
                ],
            ],
            'scales' => [
                'x' => [
                    'grid' => ['display' => false],
                    'border' => ['display' => false],
                    'ticks' => ['maxRotation' => 0, 'font' => ['size' => 10]],
                ],
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => ['precision' => 0, 'font' => ['size' => 10]],
                    'grid' => ['display' => false],
                    'border' => ['display' => false],
                ],
            ],
        ];
    }
}
