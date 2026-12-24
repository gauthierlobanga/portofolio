<?php

namespace App\Filament\Resources\Formations\Tables;

use App\Models\Formation;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

class FormationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                SpatieMediaLibraryImageColumn::make('cover')
                    ->label('Image')
                    ->collection('cover')
                    ->conversion('thumb')
                    ->circular()
                    ->imageSize(40)
                    ->toggleable(),

                TextColumn::make('title')
                    ->label('Formation')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Formation $record): string => $record->getPlainTextExcerpt(30)),

                TextColumn::make('category.name')
                    ->label('Catégorie')
                    ->badge()
                    ->color(fn ($record) => $record->category?->color ?? 'gray')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('user.name')
                    ->label('Auteur')
                    ->formatStateUsing(function ($record) {
                        $user = $record->user;
                        if (! $user) {
                            return '—';
                        }
                        $avatarUrl = $user->avatar_url ?? Storage::url('images/gaudev-hero.png');
                        $name = e($user->name);
                        $email = e($user->email);

                        return "
            <div style='display: flex; align-items: center; gap: 0.75rem;'>
                <img src='{$avatarUrl}' alt='{$name}' style='width: 2rem; height: 2rem; border-radius: 9999px; object-fit: cover;' />
                <div>
                    <span style='font-weight: 600;'>{$name}</span><br>
                    <span style='font-size: 0.75rem; color: #6b7280;'>{$email}</span>
                </div>
            </div>
        ";
                    })
                    ->html()
                    ->sortable(query: function ($query, $direction) {
                        $query->join('users', 'formations.user_id', '=', 'users.id')
                            ->orderBy('users.name', $direction);
                    })
                    ->toggleable()
                    ->placeholder('—'),

                TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'planned' => 'Planifié',
                        'ongoing' => 'En cours',
                        'completed' => 'Terminé',
                    })
                    ->color(fn ($state) => match ($state) {
                        'planned' => 'gray',
                        'ongoing' => 'warning',
                        'completed' => 'success',
                    })
                    ->sortable(),

                TextColumn::make('delivery_mode')
                    ->label('Mode')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => Formation::deliveryModes()[$state] ?? 'Non précisé')
                    ->color(fn ($state): string => match ($state) {
                        'online' => 'info',
                        'in_person' => 'success',
                        'hybrid' => 'warning',
                        default => 'gray',
                    })
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('duration')
                    ->label('Durée')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('niveau')
                    ->label('Niveau')
                    ->badge()
                    ->color('info')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('location')
                    ->label('Lieu')
                    ->searchable()
                    ->icon('heroicon-m-map-pin')
                    ->toggleable(),

                TextColumn::make('start_date')
                    ->label('Début')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('end_date')
                    ->label('Fin')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('published_at')
                    ->label('Publication')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('price')
                    ->label('Tarif')
                    ->money(fn (Formation $record): string => $record->currency ?: 'USD')
                    ->placeholder('Gratuit')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('capacity')
                    ->label('Places')
                    ->numeric()
                    ->placeholder('Illimitées')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('registrations_count')
                    ->label('Inscriptions')
                    ->counts('registrations')
                    ->numeric()
                    ->badge()
                    ->color('success')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('registration_deadline')
                    ->label('Clôture des inscriptions')
                    ->date('d/m/Y')
                    ->placeholder('Aucune')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                IconColumn::make('is_active')
                    ->label('Actif')
                    ->boolean()
                    ->sortable()
                    ->toggleable(),

                IconColumn::make('requires_registration_approval')
                    ->label('Approbation requise')
                    ->boolean()
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('views_count')
                    ->label('Vues')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('meta')
                    ->label('Métadonnées')
                    ->formatStateUsing(fn ($state): string => is_array($state) ? (json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '') : (string) $state)
                    ->limit(80)
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Création')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->label('Mise à jour')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Statut')
                    ->options([
                        'planned' => 'Planifié',
                        'ongoing' => 'En cours',
                        'completed' => 'Terminé',
                    ]),
                SelectFilter::make('niveau')
                    ->label('Niveau')
                    ->options([
                        'Débutant' => 'Débutant',
                        'Intermédiaire' => 'Intermédiaire',
                        'Junior' => 'Junior',
                        'Senior' => 'Senior',
                        'Avancé' => 'Avancé',
                        'Tous niveaux' => 'Tous niveaux',
                    ]),
                SelectFilter::make('is_active')
                    ->label('Actif')
                    ->options([
                        1 => 'Oui',
                        0 => 'Non',
                    ]),
                SelectFilter::make('formation_category_id')
                    ->label('Catégorie')
                    ->relationship('category', 'name'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),

                // Groupe d'actions pour le changement de statut
                ActionGroup::make([
                    Action::make('markPlanned')
                        ->label('Marquer comme planifié')
                        ->icon('heroicon-o-calendar-days')
                        ->color('gray')
                        ->requiresConfirmation()
                        ->modalHeading('Changer le statut en "Planifié"')
                        ->modalDescription('Cette action va définir la formation comme planifiée. Continuer ?')
                        ->action(fn (Formation $record) => $record->update(['status' => 'planned'])),
                    Action::make('markOngoing')
                        ->label('Marquer comme en cours')
                        ->icon('heroicon-o-play-circle')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalHeading('Changer le statut en "En cours"')
                        ->modalDescription('Cette action va définir la formation comme en cours. Continuer ?')
                        ->action(fn (Formation $record) => $record->update(['status' => 'ongoing'])),
                    Action::make('markCompleted')
                        ->label('Marquer comme terminée')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Changer le statut en "Terminée"')
                        ->modalDescription('Cette action va définir la formation comme terminée. Continuer ?')
                        ->action(fn (Formation $record) => $record->update(['status' => 'completed'])),
                ])
                    ->label('Statut')
                    ->icon('heroicon-o-arrow-path')
                    ->button(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    Action::make('allMarkPlanned')
                        ->label('Tout en planifié')
                        ->icon('heroicon-o-calendar-days')
                        ->color('gray')
                        ->requiresConfirmation()
                        ->modalHeading('Marquer toutes les formations comme planifiées')
                        ->modalDescription('Cette action affectera TOUTES les formations. Continuer ?')
                        ->action(fn () => Formation::query()->update(['status' => 'planned'])),
                    Action::make('allMarkOngoing')
                        ->label('Tout en cours')
                        ->icon('heroicon-o-play-circle')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalHeading('Marquer toutes les formations comme en cours')
                        ->modalDescription('Cette action affectera TOUTES les formations. Continuer ?')
                        ->action(fn () => Formation::query()->update(['status' => 'ongoing'])),
                    Action::make('allMarkCompleted')
                        ->label('Tout terminé')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Marquer toutes les formations comme terminées')
                        ->modalDescription('Cette action affectera TOUTES les formations. Continuer ?')
                        ->action(fn () => Formation::query()->update(['status' => 'completed'])),
                    BulkActionGroup::make([]),
                ]),
            ])
            ->defaultSort('start_date', 'desc')
            ->striped()
            ->persistInSession()
            ->reorderableColumns()
            ->deferLoading();
    }
}
