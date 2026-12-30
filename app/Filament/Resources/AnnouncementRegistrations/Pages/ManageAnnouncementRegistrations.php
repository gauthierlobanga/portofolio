<?php

namespace App\Filament\Resources\AnnouncementRegistrations\Pages;

use App\Filament\Resources\AnnouncementRegistrations\AnnouncementRegistrationResource;
use App\Filament\Resources\AnnouncementRegistrations\Widgets\AnnouncementRegistrationStatsWidget;
use App\Models\AnnouncementRegistration;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ManageAnnouncementRegistrations extends ManageRecords
{
    protected static string $resource = AnnouncementRegistrationResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            AnnouncementRegistrationStatsWidget::class,
        ];
    }

    public function getTabs(): array
    {
        return [
            'pending' => Tab::make('Paiement à confirmer')
                ->badge(fn (): int => AnnouncementRegistration::query()->where('payment_status', AnnouncementRegistration::PAYMENT_PENDING)->count())
                ->deferBadge()
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('payment_status', AnnouncementRegistration::PAYMENT_PENDING))
                ->excludeQueryWhenResolvingRecord(),
            'all' => Tab::make('Toutes')
                ->badge(fn (): int => AnnouncementRegistration::query()->count())
                ->deferBadge()
                ->badgeColor('gray'),
            'paid' => Tab::make('Payées ou gratuites')
                ->badge(fn (): int => AnnouncementRegistration::query()->whereIn('payment_status', [
                    AnnouncementRegistration::PAYMENT_PAID,
                    AnnouncementRegistration::PAYMENT_FREE,
                ])->count())
                ->deferBadge()
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('payment_status', [
                    AnnouncementRegistration::PAYMENT_PAID,
                    AnnouncementRegistration::PAYMENT_FREE,
                ]))
                ->excludeQueryWhenResolvingRecord(),
            'attended' => Tab::make('Présents')
                ->badge(fn (): int => AnnouncementRegistration::query()->where('attendance_status', AnnouncementRegistration::ATTENDANCE_ATTENDED)->count())
                ->deferBadge()
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('attendance_status', AnnouncementRegistration::ATTENDANCE_ATTENDED))
                ->excludeQueryWhenResolvingRecord(),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'pending';
    }
}
