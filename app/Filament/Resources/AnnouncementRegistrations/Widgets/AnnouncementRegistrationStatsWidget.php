<?php

namespace App\Filament\Resources\AnnouncementRegistrations\Widgets;

use App\Models\AnnouncementRegistration;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

class AnnouncementRegistrationStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $stats = AnnouncementRegistration::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN payment_status = ? THEN 1 ELSE 0 END) as pending_payment', [AnnouncementRegistration::PAYMENT_PENDING])
            ->selectRaw('SUM(CASE WHEN payment_status = ? THEN 1 ELSE 0 END) as paid', [AnnouncementRegistration::PAYMENT_PAID])
            ->selectRaw('SUM(CASE WHEN attendance_status = ? THEN 1 ELSE 0 END) as attended', [AnnouncementRegistration::ATTENDANCE_ATTENDED])
            ->toBase()
            ->first();

        return [
            Stat::make('Inscriptions', Number::format((int) $stats->total))
                ->description('Participants enregistrés')
                ->descriptionIcon(Heroicon::OutlinedTicket)
                ->color('primary'),
            Stat::make('Paiements à confirmer', Number::format((int) $stats->pending_payment))
                ->description('Demandes nécessitant une vérification')
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->color('warning'),
            Stat::make('Paiements reçus', Number::format((int) $stats->paid))
                ->description('Inscriptions payées')
                ->descriptionIcon(Heroicon::OutlinedCreditCard)
                ->color('success'),
            Stat::make('Présents', Number::format((int) $stats->attended))
                ->description('Présences marquées')
                ->descriptionIcon(Heroicon::OutlinedCheckCircle)
                ->color('info'),
        ];
    }
}
