<?php

namespace App\Filament\Resources\RewardRedemptions\Widgets;

use App\Models\RewardRedemption;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

class RewardRedemptionStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $stats = RewardRedemption::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as pending', [RewardRedemption::STATUS_PENDING])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as fulfilled', [RewardRedemption::STATUS_FULFILLED])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN points_spent ELSE 0 END), 0) as points_awarded', [RewardRedemption::STATUS_FULFILLED])
            ->toBase()
            ->first();

        return [
            Stat::make('Demandes', Number::format((int) $stats->total))
                ->description('Toutes les demandes de récompense')
                ->descriptionIcon(Heroicon::OutlinedGift)
                ->color('primary'),
            Stat::make('À traiter', Number::format((int) $stats->pending))
                ->description('Demandes en attente de traitement')
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->color('warning'),
            Stat::make('Accordées', Number::format((int) $stats->fulfilled))
                ->description('Récompenses remises')
                ->descriptionIcon(Heroicon::OutlinedCheckCircle)
                ->color('success'),
            Stat::make('Points accordés', Number::format((int) $stats->points_awarded))
                ->description('Points des demandes accordées')
                ->descriptionIcon(Heroicon::OutlinedSparkles)
                ->color('info'),
        ];
    }
}
