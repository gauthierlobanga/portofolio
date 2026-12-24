<?php

namespace App\Filament\Resources\LearningCredentials\Pages;

use App\Filament\Resources\CampusLearning\Pages\ListCampusResourceRecords;
use App\Filament\Resources\LearningCredentials\LearningCredentialResource;
use Filament\Actions\CreateAction;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListLearningCredentials extends ListCampusResourceRecords
{
    protected static string $resource = LearningCredentialResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        $now = now();

        return [
            'all' => Tab::make('Toutes les attestations'),
            'valid' => Tab::make('Valides')
                ->badge(LearningCredentialResource::getEloquentQuery()
                    ->whereNull('revoked_at')
                    ->where(fn (Builder $query): Builder => $query
                        ->whereNull('expires_at')
                        ->orWhere('expires_at', '>', $now))
                    ->count())
                ->badgeColor('success')
                ->icon(Heroicon::OutlinedCheckBadge)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->whereNull('revoked_at')
                    ->where(fn (Builder $query): Builder => $query
                        ->whereNull('expires_at')
                        ->orWhere('expires_at', '>', $now))),
            'expired' => Tab::make('Expirées')
                ->badge(LearningCredentialResource::getEloquentQuery()
                    ->whereNull('revoked_at')
                    ->where('expires_at', '<=', $now)
                    ->count())
                ->badgeColor('warning')
                ->icon(Heroicon::OutlinedClock)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->whereNull('revoked_at')
                    ->where('expires_at', '<=', $now)),
            'revoked' => Tab::make('Révoquées')
                ->badge(LearningCredentialResource::getEloquentQuery()->whereNotNull('revoked_at')->count())
                ->badgeColor('danger')
                ->icon(Heroicon::OutlinedNoSymbol)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereNotNull('revoked_at')),
        ];
    }
}
