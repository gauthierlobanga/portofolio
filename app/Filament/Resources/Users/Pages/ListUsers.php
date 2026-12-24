<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'active' => Tab::make('Actifs')
                ->icon('heroicon-o-user-group')
                ->badge(fn (): int => User::query()->where('is_active', true)->count())
                ->deferBadge()
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_active', true))
                ->excludeQueryWhenResolvingRecord(),
            'all' => Tab::make('Tous')
                ->icon('heroicon-o-users')
                ->badge(fn (): int => User::query()->count())
                ->deferBadge()
                ->badgeColor('gray'),
            'inactive' => Tab::make('Inactifs')
                ->icon('heroicon-o-user-minus')
                ->badge(fn (): int => User::query()->where('is_active', false)->count())
                ->deferBadge()
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_active', false))
                ->excludeQueryWhenResolvingRecord(),
            'verified' => Tab::make('E-mail vérifié')
                ->icon('heroicon-o-shield-check')
                ->badge(fn (): int => User::query()->whereNotNull('email_verified_at')->count())
                ->deferBadge()
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereNotNull('email_verified_at'))
                ->excludeQueryWhenResolvingRecord(),
            'unverified' => Tab::make('À vérifier')
                ->icon('heroicon-o-shield-exclamation')
                ->badge(fn (): int => User::query()->whereNull('email_verified_at')->count())
                ->deferBadge()
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereNull('email_verified_at'))
                ->excludeQueryWhenResolvingRecord(),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'active';
    }
}
