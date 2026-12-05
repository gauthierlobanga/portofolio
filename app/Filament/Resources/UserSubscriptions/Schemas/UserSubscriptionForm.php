<?php

namespace App\Filament\Resources\UserSubscriptions\Schemas;

use App\Models\Formation;
use App\Models\UserSubscription;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserSubscriptionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Détails de l’abonnement')
                    ->columns(2)
                    ->schema([
                        Select::make('user_id')
                            ->label(__('Apprenant'))
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),

                        Select::make('plan_abonnement_id')
                            ->label(__('Plan Premium'))
                            ->relationship('plan', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),

                        Select::make('status')
                            ->label(__('Statut'))
                            ->options(UserSubscription::statusOptions())
                            ->required()
                            ->default(UserSubscription::STATUS_PENDING),

                        TextInput::make('invoice_number')
                            ->label(__('N° de facture'))
                            ->disabled()
                            ->dehydrated(false),

                        Select::make('payment_method')
                            ->label(__('Méthode'))
                            ->options([
                                UserSubscription::METHOD_MOBILE_MONEY => 'Mobile Money (RDC)',
                                UserSubscription::METHOD_STRIPE => 'Stripe',
                                UserSubscription::METHOD_BANK_TRANSFER => 'Virement bancaire',
                                UserSubscription::METHOD_POINTS => 'GauDev Rewards',
                            ])
                            ->required(),

                        TextInput::make('payment_provider')
                            ->label(__('Opérateur / Canal'))
                            ->maxLength(64),

                        TextInput::make('payment_reference')
                            ->label(__('Référence transaction'))
                            ->maxLength(255),

                        TextInput::make('phone_number')
                            ->label(__('Téléphone Mobile Money'))
                            ->maxLength(32),

                        TextInput::make('amount')
                            ->label(__('Montant payé'))
                            ->numeric()
                            ->required(),

                        Select::make('currency')
                            ->label(__('Devise'))
                            ->options(Formation::currencyOptions())
                            ->default('USD'),

                        DateTimePicker::make('starts_at')
                            ->label(__('Début d’accès')),

                        DateTimePicker::make('ends_at')
                            ->label(__('Fin d’accès')),

                        Textarea::make('admin_notes')
                            ->label(__('Notes internes'))
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
