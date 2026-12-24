<?php

namespace App\Filament\Resources\UserProjectSubmissions\Pages;

use App\Filament\Resources\UserProjectSubmissions\UserProjectSubmissionResource;
use App\Models\UserProjectSubmission;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListUserProjectSubmissions extends ListRecords
{
    protected static string $resource = UserProjectSubmissionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'submitted' => Tab::make('À corriger')
                ->icon('heroicon-o-inbox-stack')
                ->badge(fn (): int => UserProjectSubmission::query()->where('status', UserProjectSubmission::STATUS_SUBMITTED)->count())
                ->deferBadge()
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', UserProjectSubmission::STATUS_SUBMITTED))
                ->excludeQueryWhenResolvingRecord(),
            'all' => Tab::make('Toutes')
                ->icon('heroicon-o-rectangle-stack')
                ->badge(fn (): int => UserProjectSubmission::query()->count())
                ->deferBadge()
                ->badgeColor('gray'),
            'pending' => Tab::make('En attente')
                ->icon('heroicon-o-clock')
                ->badge(fn (): int => UserProjectSubmission::query()->where('status', UserProjectSubmission::STATUS_PENDING)->count())
                ->deferBadge()
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', UserProjectSubmission::STATUS_PENDING))
                ->excludeQueryWhenResolvingRecord(),
            'graded' => Tab::make('Notés')
                ->icon('heroicon-o-check-circle')
                ->badge(fn (): int => UserProjectSubmission::query()->where('status', UserProjectSubmission::STATUS_GRADED)->count())
                ->deferBadge()
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', UserProjectSubmission::STATUS_GRADED))
                ->excludeQueryWhenResolvingRecord(),
            'rejected' => Tab::make('À reprendre')
                ->icon('heroicon-o-arrow-path')
                ->badge(fn (): int => UserProjectSubmission::query()->where('status', UserProjectSubmission::STATUS_REJECTED)->count())
                ->deferBadge()
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', UserProjectSubmission::STATUS_REJECTED))
                ->excludeQueryWhenResolvingRecord(),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'submitted';
    }
}
