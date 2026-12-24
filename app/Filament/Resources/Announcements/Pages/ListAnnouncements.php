<?php

namespace App\Filament\Resources\Announcements\Pages;

use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Models\Announcement;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListAnnouncements extends ListRecords
{
    protected static string $resource = AnnouncementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'active' => Tab::make('Actives')
                ->icon('heroicon-o-megaphone')
                ->badge(fn (): int => Announcement::query()->where('is_active', true)->count())
                ->deferBadge()
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_active', true))
                ->excludeQueryWhenResolvingRecord(),
            'all' => Tab::make('Toutes')
                ->icon('heroicon-o-rectangle-stack')
                ->badge(fn (): int => Announcement::query()->count())
                ->deferBadge()
                ->badgeColor('gray'),
            'inactive' => Tab::make('Désactivées')
                ->icon('heroicon-o-eye-slash')
                ->badge(fn (): int => Announcement::query()->where('is_active', false)->count())
                ->deferBadge()
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_active', false))
                ->excludeQueryWhenResolvingRecord(),
            'scheduled' => Tab::make('Planifiées')
                ->icon('heroicon-o-calendar')
                ->badge(fn (): int => Announcement::query()->where('is_active', true)->where('starts_at', '>', now())->count())
                ->deferBadge()
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_active', true)->where('starts_at', '>', now()))
                ->excludeQueryWhenResolvingRecord(),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'active';
    }
}
