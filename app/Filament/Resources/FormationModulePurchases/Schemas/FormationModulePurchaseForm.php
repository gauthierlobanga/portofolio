<?php

namespace App\Filament\Resources\FormationModulePurchases\Schemas;

use App\Models\FormationModulePurchase;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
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

                        TextInput::make('discount_amount')
                            ->label(__('Réduction appliquée'))
                            ->disabled()
                            ->dehydrated(false),

                        Select::make('coupon_id')
                            ->label(__('Code promotionnel'))
                            ->relationship('coupon', 'code')
                            ->disabled()
                            ->dehydrated(false),

                        TextInput::make('payment_method')
                            ->label(__('Moyen de paiement'))
                            ->disabled()
                            ->dehydrated(false),

                        TextInput::make('payment_provider')
                            ->label(__('Canal de paiement'))
                            ->disabled()
                            ->dehydrated(false),

                        TextInput::make('invoice_number')
                            ->label(__('Numéro de facture'))
                            ->disabled()
                            ->dehydrated(false),

                        DateTimePicker::make('terms_accepted_at')
                            ->label(__('Conditions acceptées le'))
                            ->disabled()
                            ->dehydrated(false),

                        DateTimePicker::make('approved_at')
                            ->label(__('Paiement validé le'))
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
