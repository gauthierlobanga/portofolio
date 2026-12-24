<?php

namespace App\Filament\Widgets;

use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;
use Livewire\Attributes\Locked;

class CampusResourceStatsWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected ?string $pollingInterval = null;

    #[Locked]
    public int $totalRecords = 0;

    /** @var list<int> */
    #[Locked]
    public array $monthlyRecords = [];

    protected ?string $heading = 'Vue d’ensemble';

    protected ?string $description = 'Activité de cette ressource Campus';

    protected function getStats(): array
    {
        $monthlyRecords = array_slice(array_map('intval', $this->monthlyRecords), -6);
        $monthlyRecords = array_pad($monthlyRecords, -6, 0);
        $recentRecords = array_sum($monthlyRecords);
        $currentMonthRecords = $monthlyRecords[5];
        $lastMonthRecords = $monthlyRecords[4];
        $twoMonthsAgoRecords = $monthlyRecords[3];
        $monthlyAverage = $recentRecords / 6;

        $recentRecordsShare = $this->totalRecords > 0
            ? ($recentRecords / $this->totalRecords) * 100
            : 0;
        $currentMonthGrowth = $this->calculatePercentageChange($currentMonthRecords, $lastMonthRecords);
        $lastMonthGrowth = $this->calculatePercentageChange($lastMonthRecords, $twoMonthsAgoRecords);
        $currentMonthVsAverage = $this->calculatePercentageChange($currentMonthRecords, $monthlyAverage);

        return [
            Stat::make('Total enregistrements', Number::format($this->totalRecords))
                ->description(sprintf(
                    '%s %% du total créés sur les 6 derniers mois · tendance mensuelle',
                    $this->formatPercentage($recentRecordsShare),
                ))
                ->descriptionIcon(Heroicon::OutlinedRectangleStack)
                ->chart($monthlyRecords)
                ->color('primary'),
            Stat::make('Nouveaux ce mois', Number::format($currentMonthRecords))
                ->description($this->formatComparison($currentMonthGrowth, 'au mois dernier'))
                ->descriptionIcon($this->getTrendIcon($currentMonthGrowth))
                ->chart($monthlyRecords)
                ->color($this->getTrendColor($currentMonthGrowth)),
            Stat::make('Mois dernier', Number::format($lastMonthRecords))
                ->description($this->formatComparison($lastMonthGrowth, 'au mois précédent'))
                ->descriptionIcon($this->getTrendIcon($lastMonthGrowth))
                ->chart($monthlyRecords)
                ->color($this->getTrendColor($lastMonthGrowth)),
            Stat::make('Moyenne / mois', Number::format($monthlyAverage, 1))
                ->description($this->formatComparison($currentMonthVsAverage, 'à la moyenne des 6 derniers mois'))
                ->descriptionIcon($this->getTrendIcon($currentMonthVsAverage))
                ->chart($monthlyRecords)
                ->color($this->getTrendColor($currentMonthVsAverage)),
        ];
    }

    protected function getColumns(): array
    {
        return [
            'default' => 1,
            'sm' => 2,
            'xl' => 4,
        ];
    }

    private function calculatePercentageChange(int|float $current, int|float $previous): ?float
    {
        if ($previous === 0) {
            return $current === 0 ? 0.0 : null;
        }

        return (($current - $previous) / $previous) * 100;
    }

    private function formatComparison(?float $percentage, string $reference): string
    {
        if ($percentage === null) {
            return 'Nouvelle activité · aucune base de comparaison';
        }

        if ($percentage === 0.0) {
            return "Stable par rapport {$reference}";
        }

        $sign = $percentage > 0 ? '+' : '−';

        return sprintf(
            '%s%s %% par rapport %s',
            $sign,
            $this->formatPercentage(abs($percentage)),
            $reference,
        );
    }

    private function formatPercentage(float $percentage): string
    {
        return number_format($percentage, 1, ',', ' ');
    }

    private function getTrendColor(?float $percentage): string
    {
        return match (true) {
            $percentage === null, $percentage > 0 => 'success',
            $percentage < 0 => 'danger',
            default => 'info',
        };
    }

    private function getTrendIcon(?float $percentage): Heroicon
    {
        return match (true) {
            $percentage === null, $percentage > 0 => Heroicon::OutlinedArrowTrendingUp,
            $percentage < 0 => Heroicon::OutlinedArrowTrendingDown,
            default => Heroicon::OutlinedArrowRight,
        };
    }
}
