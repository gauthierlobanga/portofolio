<?php

namespace App\Filament\Resources\NewsletterCampaigns\RelationManagers;

use App\Filament\Resources\NewsletterSends\NewsletterSendResource;
use App\Models\NewsletterSend;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class EnvoisRelationManager extends RelationManager
{
    protected static string $relationship = 'envois';

    public function form(Schema $schema): Schema
    {
        return NewsletterSendResource::form($schema);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('email')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('email')
                    ->label(__('Destinataire'))
                    ->searchable(),
                TextColumn::make('status')
                    ->label(__('Statut'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        NewsletterSend::STATUS_ENVOYE => __('Envoyé'),
                        NewsletterSend::STATUS_OUVERT => __('Ouvert'),
                        NewsletterSend::STATUS_CLIQUE => __('Cliqué'),
                        NewsletterSend::STATUS_ERREUR => __('Erreur'),
                        NewsletterSend::STATUS_DESABONNE => __('Désabonné'),
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        NewsletterSend::STATUS_OUVERT => 'warning',
                        NewsletterSend::STATUS_CLIQUE => 'success',
                        NewsletterSend::STATUS_ERREUR => 'danger',
                        NewsletterSend::STATUS_DESABONNE => 'gray',
                        default => 'primary',
                    }),
                TextColumn::make('opened_at')
                    ->label(__('Ouvert le'))
                    ->dateTime()
                    ->placeholder('—'),
                TextColumn::make('clicked_at')
                    ->label(__('Cliqué le'))
                    ->dateTime()
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label(__('Envoyé le'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('Statut'))
                    ->options([
                        NewsletterSend::STATUS_ENVOYE => __('Envoyé'),
                        NewsletterSend::STATUS_OUVERT => __('Ouvert'),
                        NewsletterSend::STATUS_CLIQUE => __('Cliqué'),
                        NewsletterSend::STATUS_ERREUR => __('Erreur'),
                        NewsletterSend::STATUS_DESABONNE => __('Désabonné'),
                    ]),
            ]);
    }
}
