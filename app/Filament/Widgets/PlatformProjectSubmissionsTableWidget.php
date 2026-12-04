<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithDashboardFilters;
use App\Models\UserProjectSubmission;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class PlatformProjectSubmissionsTableWidget extends TableWidget
{
    use InteractsWithDashboardFilters;

    protected static ?string $heading = 'Projets à corriger';

    protected static ?int $sort = 16;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $query = $this->applyDateRange(
            UserProjectSubmission::query()
                ->with(['project', 'user'])
                ->where('status', UserProjectSubmission::STATUS_SUBMITTED)
                ->latest('submitted_at'),
            'submitted_at',
        );

        return $table
            ->query($query)
            ->columns([
                TextColumn::make('project.title')
                    ->label(__('Projet'))
                    ->searchable(),
                TextColumn::make('user.name')
                    ->label(__('Apprenant'))
                    ->searchable(),
                TextColumn::make('submitted_at')
                    ->label(__('Soumis'))
                    ->since()
                    ->sortable(),
            ])
            ->paginated(false)
            ->emptyStateHeading(__('Aucun projet à corriger'))
            ->emptyStateDescription(__('Les nouvelles remises des apprenants seront listées ici.'))
            ->poll('15s');
    }
}
