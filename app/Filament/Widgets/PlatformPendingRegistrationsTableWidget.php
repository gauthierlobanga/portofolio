<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithDashboardFilters;
use App\Models\FormationRegistration;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class PlatformPendingRegistrationsTableWidget extends TableWidget
{
    use InteractsWithDashboardFilters;

    protected static ?string $heading = 'Inscriptions en attente';

    protected static ?int $sort = 15;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $query = $this->applyDateRange(
            FormationRegistration::query()
                ->with(['user', 'formation'])
                ->whereIn('status', [
                    FormationRegistration::STATUS_PENDING,
                    FormationRegistration::STATUS_WAITLISTED,
                ])
                ->latest('created_at'),
        );

        if (($paymentStatus = $this->paymentStatusFilter()) !== null) {
            $query->where('payment_status', $paymentStatus);
        }

        return $table
            ->query($query)
            ->columns([
                TextColumn::make('user.name')
                    ->label(__('Apprenant'))
                    ->searchable(),
                TextColumn::make('formation.title')
                    ->label(__('Formation'))
                    ->searchable(),
                TextColumn::make('status')
                    ->label(__('Statut'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => FormationRegistration::statusOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => $state === FormationRegistration::STATUS_WAITLISTED ? 'warning' : 'info'),
                TextColumn::make('payment_status')
                    ->label(__('Paiement'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => FormationRegistration::paymentStatusOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        FormationRegistration::PAYMENT_PAID, FormationRegistration::PAYMENT_FREE => 'success',
                        FormationRegistration::PAYMENT_FAILED => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('created_at')
                    ->label(__('Reçue'))
                    ->since()
                    ->sortable(),
            ])
            ->paginated(false)
            ->emptyStateHeading(__('Aucune demande en attente'))
            ->emptyStateDescription(__('Les nouvelles inscriptions apparaîtront ici automatiquement.'))
            ->poll('15s');
    }
}
