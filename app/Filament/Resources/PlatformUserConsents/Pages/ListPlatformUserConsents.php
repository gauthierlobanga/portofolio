<?php

namespace App\Filament\Resources\PlatformUserConsents\Pages;

use App\Filament\Resources\CampusLearning\Pages\ListCampusResourceRecords;
use App\Filament\Resources\PlatformUserConsents\PlatformUserConsentResource;
use Filament\Actions\CreateAction;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListPlatformUserConsents extends ListCampusResourceRecords
{
    protected static string $resource = PlatformUserConsentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Tous les consentements'),
            'active' => Tab::make('Acceptés')
                ->badge(PlatformUserConsentResource::getEloquentQuery()
                    ->where('accepted', true)
                    ->whereNull('revoked_at')
                    ->count())
                ->badgeColor('success')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->where('accepted', true)
                    ->whereNull('revoked_at')),
            'declined' => Tab::make('Refusés')
                ->badge(PlatformUserConsentResource::getEloquentQuery()
                    ->where('accepted', false)
                    ->whereNull('revoked_at')
                    ->count())
                ->badgeColor('gray')
                ->icon(Heroicon::OutlinedXCircle)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->where('accepted', false)
                    ->whereNull('revoked_at')),
            'revoked' => Tab::make('Révoqués')
                ->badge(PlatformUserConsentResource::getEloquentQuery()->whereNotNull('revoked_at')->count())
                ->badgeColor('warning')
                ->icon(Heroicon::OutlinedNoSymbol)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereNotNull('revoked_at')),
        ];
    }
}
