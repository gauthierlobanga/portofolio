<?php

namespace App\Filament\Resources\FormationRegistrations\Pages;

use App\Filament\Resources\FormationRegistrations\FormationRegistrationResource;
use App\Filament\Resources\FormationRegistrations\Widgets\FormationStatsWidget;
use App\Models\FormationRegistration;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListFormationRegistrations extends ListRecords
{
    protected static string $resource = FormationRegistrationResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            FormationStatsWidget::class,
        ];
    }

    public function getTabs(): array
    {
        return [
            'pending' => Tab::make('À traiter')
                ->icon('heroicon-o-clock')
                ->badge(fn (): int => FormationRegistration::query()->where('status', FormationRegistration::STATUS_PENDING)->count())
                ->deferBadge()
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', FormationRegistration::STATUS_PENDING))
                ->excludeQueryWhenResolvingRecord(),
            'all' => Tab::make('Toutes')
                ->icon('heroicon-o-rectangle-stack')
                ->badge(fn (): int => FormationRegistration::query()->count())
                ->deferBadge()
                ->badgeColor('gray'),
            'approved' => Tab::make('Approuvées')
                ->icon('heroicon-o-check-circle')
                ->badge(fn (): int => FormationRegistration::query()->where('status', FormationRegistration::STATUS_APPROVED)->count())
                ->deferBadge()
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', FormationRegistration::STATUS_APPROVED))
                ->excludeQueryWhenResolvingRecord(),
            'waitlisted' => Tab::make('Liste d’attente')
                ->icon('heroicon-o-queue-list')
                ->badge(fn (): int => FormationRegistration::query()->where('status', FormationRegistration::STATUS_WAITLISTED)->count())
                ->deferBadge()
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', FormationRegistration::STATUS_WAITLISTED))
                ->excludeQueryWhenResolvingRecord(),
            'closed' => Tab::make('Clôturées')
                ->icon('heroicon-o-archive-box')
                ->badge(fn (): int => FormationRegistration::query()->whereIn('status', [FormationRegistration::STATUS_REJECTED, FormationRegistration::STATUS_CANCELLED])->count())
                ->deferBadge()
                ->badgeColor('gray')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('status', [FormationRegistration::STATUS_REJECTED, FormationRegistration::STATUS_CANCELLED]))
                ->excludeQueryWhenResolvingRecord(),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'pending';
    }
}
