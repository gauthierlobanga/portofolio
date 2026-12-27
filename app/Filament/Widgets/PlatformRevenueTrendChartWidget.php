<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithDashboardFilters;
use App\Models\FormationModulePurchase;
use App\Models\FormationRegistration;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;

class PlatformRevenueTrendChartWidget extends ChartWidget
{
    use InteractsWithDashboardFilters;

    protected ?string $maxHeight = '18rem';

    protected ?string $heading = 'Évolution des revenus';

    protected static ?int $sort = 12;

    protected function getData(): array
    {
        $months = $this->monthsWindow();
        $paymentStatus = $this->paymentStatusFilter();

        $revenues = array_map(function (CarbonImmutable $month) use ($paymentStatus): float {
            if ($paymentStatus !== null && $paymentStatus !== FormationRegistration::PAYMENT_PAID) {
                return 0.0;
            }

            $registrationRevenue = (float) FormationRegistration::query()
                ->where('payment_status', FormationRegistration::PAYMENT_PAID)
                ->whereBetween('created_at', [$month->startOfMonth(), $month->endOfMonth()])
                ->sum('amount');

            $moduleRevenue = (float) FormationModulePurchase::query()
                ->where('status', FormationModulePurchase::STATUS_PAID)
                ->whereBetween('created_at', [$month->startOfMonth(), $month->endOfMonth()])
                ->sum('amount');

            return round($registrationRevenue + $moduleRevenue, 2);
        }, $months);

        return [
            'datasets' => [
                [
                    'label' => __('Revenus encaissés'),
                    'data' => $revenues,
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.14)',
                    'borderWidth' => 2,
                    'tension' => 0.35,
                    'fill' => true,
                    'showEndValueLabel' => true,
                ],
            ],
            'labels' => array_map(fn (CarbonImmutable $month): string => $month->translatedFormat('M Y'), $months),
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
                    'ticks' => ['font' => ['size' => 10]],
                    'grid' => ['display' => false],
                    'border' => ['display' => false],
                ],
            ],
        ];
    }
}
