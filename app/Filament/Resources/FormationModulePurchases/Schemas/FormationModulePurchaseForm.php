<?php

namespace App\Filament\Resources\FormationModulePurchases\Schemas;

use App\Models\FormationModulePurchase;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class FormationModulePurchaseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Détails de l’achat de module'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('module.formation.title')
                            ->label(__('Formation'))
                            ->formatStateUsing(fn (?FormationModulePurchase $record): ?string => $record?->module?->formation?->title)
                            ->disabled()
                            ->dehydrated(false),

                        TextInput::make('module.title')
                            ->label(__('Module'))
                            ->formatStateUsing(fn (?FormationModulePurchase $record): ?string => $record?->module?->title)
                            ->disabled()
                            ->dehydrated(false),

                        TextInput::make('user.name')
                            ->label(__('Apprenant'))
                            ->formatStateUsing(fn (?FormationModulePurchase $record): ?string => $record?->user?->name)
                            ->disabled()
                            ->dehydrated(false),

                        TextInput::make('status')
                            ->label(__('Statut'))
                            ->formatStateUsing(fn (?string $state): string => $state !== null ? (FormationModulePurchase::statusOptions()[$state] ?? $state) : '')
                            ->disabled()
                            ->dehydrated(false),

                        TextInput::make('payment_reference')
                            ->label(__('Référence déclarée'))
                            ->maxLength(255),

                        TextInput::make('amount')
                            ->label(__('Montant'))
                            ->disabled()
                            ->dehydrated(false),

                        TextInput::make('currency')
                            ->label(__('Devise'))
                            ->disabled()
                            ->dehydrated(false),

                        Textarea::make('admin_notes')
                            ->label(__('Notes internes'))
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
