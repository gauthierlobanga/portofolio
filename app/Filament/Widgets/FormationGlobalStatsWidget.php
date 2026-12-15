<?php

namespace App\Filament\Widgets;

use App\Models\FormationRegistration;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

class FormationGlobalStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $revenueByCurrency = FormationRegistration::query()
            ->where('payment_status', 'paid')
            ->selectRaw('currency, SUM(amount) as total')
            ->groupBy('currency')
            ->get()
            ->map(fn ($row): string => Number::currency((float) $row->total, $row->currency ?: 'USD'))
            ->implode(' · ');
        $pendingByCurrency = FormationRegistration::query()
            ->where('payment_status', 'pending')
            ->selectRaw('currency, SUM(amount) as total')
            ->groupBy('currency')
            ->get()
            ->map(fn ($row): string => Number::currency((float) $row->total, $row->currency ?: 'USD'))
            ->implode(' · ');
        $totalStudents = FormationRegistration::whereIn('status', ['approved', 'pending'])->distinct('user_id')->count('user_id');

        return [
            Stat::make('Revenus (Payé)', $revenueByCurrency ?: Number::currency(0, 'USD'))
                ->description('Total des inscriptions payées')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),
            Stat::make('En attente', $pendingByCurrency ?: Number::currency(0, 'USD'))
                ->description('Paiements en attente')
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning'),
            Stat::make('Apprenants actifs', $totalStudents)
                ->description('Total d\'utilisateurs uniques inscrits')
                ->descriptionIcon('heroicon-m-users')
                ->color('primary'),
        ];
    }
}
