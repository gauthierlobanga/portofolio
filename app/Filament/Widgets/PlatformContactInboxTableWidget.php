<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithDashboardFilters;
use App\Models\Contact;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class PlatformContactInboxTableWidget extends TableWidget
{
    use InteractsWithDashboardFilters;

    protected static ?string $heading = 'Messages de contact ouverts';

    protected static ?int $sort = 17;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $query = $this->applyDateRange(
            Contact::query()
                ->whereIn('status', [Contact::STATUS_EN_ATTENTE, Contact::STATUS_LU])
                ->latest('created_at'),
        );

        return $table
            ->query($query)
            ->columns([
                TextColumn::make('prenom')
                    ->label(__('Contact'))
                    ->formatStateUsing(fn (Contact $record): string => trim("{$record->prenom} {$record->nom}") ?: $record->email)
                    ->description(fn (Contact $record): string => $record->email)
                    ->searchable(['prenom', 'nom', 'email']),
                TextColumn::make('sujet')
                    ->label(__('Sujet'))
                    ->limit(50)
                    ->searchable(),
                TextColumn::make('priorite')
                    ->label(__('Priorité'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'urgente' => 'danger',
                        'haute' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')
                    ->label(__('Reçu'))
                    ->since()
                    ->sortable(),
            ])
            ->paginated(false)
            ->emptyStateHeading(__('Boîte de réception à jour'))
            ->emptyStateDescription(__('Les messages reçus et non traités apparaîtront ici.'))
            ->poll('15s');
    }
}
