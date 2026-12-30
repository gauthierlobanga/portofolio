<?php

namespace App\Filament\Resources\UserSubscriptions\Widgets;

use App\Models\UserSubscription;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

class UserSubscriptionStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $now = now();
        $expiringCutoff = $now->copy()->addDays(7);
        $stats = UserSubscription::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as pending', [UserSubscription::STATUS_PENDING])
            ->selectRaw('SUM(CASE WHEN status = ? AND (starts_at IS NULL OR starts_at <= ?) AND (ends_at IS NULL OR ends_at > ?) THEN 1 ELSE 0 END) as active', [
                UserSubscription::STATUS_ACTIVE,
                $now,
                $now,
            ])
            ->selectRaw('SUM(CASE WHEN status = ? AND (starts_at IS NULL OR starts_at <= ?) AND ends_at > ? AND ends_at <= ? THEN 1 ELSE 0 END) as expiring', [
                UserSubscription::STATUS_ACTIVE,
                $now,
                $now,
                $now,
                $expiringCutoff,
            ])
            ->toBase()
            ->first();

        return [
            Stat::make('Abonnements', Number::format((int) $stats->total))
                ->description('Toutes les demandes enregistrées')
                ->descriptionIcon(Heroicon::OutlinedCreditCard)
                ->color('primary'),
            Stat::make('À vérifier', Number::format((int) $stats->pending))
                ->description('Demandes en attente de validation')
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->color('warning'),
            Stat::make('Actifs maintenant', Number::format((int) $stats->active))
                ->description('Accès valides selon leurs dates')
                ->descriptionIcon(Heroicon::OutlinedCheckBadge)
                ->color('success'),
            Stat::make('Expirent sous 7 jours', Number::format((int) $stats->expiring))
                ->description('Renouvellements à anticiper')
                ->descriptionIcon(Heroicon::OutlinedCalendarDays)
                ->color('info'),
        ];
    }
}
