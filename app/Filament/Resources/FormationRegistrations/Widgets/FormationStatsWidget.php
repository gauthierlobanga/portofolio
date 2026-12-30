<?php

namespace App\Filament\Resources\FormationRegistrations\Widgets;

use App\Models\FormationRegistration;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

class FormationStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $stats = FormationRegistration::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as pending', [FormationRegistration::STATUS_PENDING])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as approved', [FormationRegistration::STATUS_APPROVED])
            ->selectRaw('SUM(CASE WHEN payment_status = ? THEN 1 ELSE 0 END) as payment_pending', [FormationRegistration::PAYMENT_PENDING])
            ->selectRaw('SUM(CASE WHEN attendance_status = ? THEN 1 ELSE 0 END) as attended', [FormationRegistration::ATTENDANCE_ATTENDED])
            ->toBase()
            ->first();

        return [
            Stat::make('Inscriptions', Number::format((int) $stats->total))
                ->description('Toutes les inscriptions visibles')
                ->descriptionIcon(Heroicon::OutlinedRectangleStack)
                ->color('primary'),
            Stat::make('À traiter', Number::format((int) $stats->pending))
                ->description('Demandes en attente de décision')
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->color('warning'),
            Stat::make('Paiements en attente', Number::format((int) $stats->payment_pending))
                ->description('Paiements à vérifier')
                ->descriptionIcon(Heroicon::OutlinedCreditCard)
                ->color('warning'),
            Stat::make('Présences confirmées', Number::format((int) $stats->attended))
                ->description(Number::format((int) $stats->approved).' inscriptions approuvées')
                ->descriptionIcon(Heroicon::OutlinedCheckCircle)
                ->color('success'),
        ];
    }
}
