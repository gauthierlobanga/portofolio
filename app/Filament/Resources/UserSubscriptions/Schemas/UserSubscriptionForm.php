<?php

namespace App\Filament\Resources\UserSubscriptions\Schemas;

use App\Filament\Forms\Components\PhoneInput;
use App\Models\Formation;
use App\Models\UserSubscription;
use App\Services\PhoneInputService;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Propaganistas\LaravelPhone\Rules\Phone;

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

                        Select::make('coupon_id')
                            ->label(__('Code promotionnel'))
                            ->relationship('coupon', 'code')
                            ->searchable()
                            ->preload()
                            ->nullable(),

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

                        PhoneInput::make('phone_number')
                            ->label(__('Téléphone Mobile Money'))
                            ->countryField('phone_number_country')
                            ->maxLength(40)
                            ->rules(['nullable', (new Phone)->countryField('phone_number_country')]),

                        Hidden::make('phone_number_country')
                            ->default(fn (): string => app(PhoneInputService::class)->defaultCountry(session('country')))
                            ->rules(app(PhoneInputService::class)->countryRules('phone_number'))
                            ->dehydrated(false),

                        TextInput::make('amount')
                            ->label(__('Montant payé'))
                            ->numeric()
                            ->required(),

                        TextInput::make('discount_amount')
                            ->label(__('Réduction appliquée'))
                            ->numeric()
                            ->minValue(0)
                            ->default(0),

                        Select::make('currency')
                            ->label(__('Devise'))
                            ->options(fn (Get $get): array => Formation::currencyOptions($get('currency')))
                            ->default('USD')
                            ->native(false),

                        TextInput::make('stripe_session_id')
                            ->label(__('Session Stripe'))
                            ->disabled()
                            ->dehydrated(false)
                            ->columnSpanFull(),

                        Textarea::make('payment_notes')
                            ->label(__('Détails communiqués pour le paiement'))
                            ->rows(3)
                            ->columnSpanFull(),

                        DateTimePicker::make('starts_at')
                            ->label(__('Début d’accès')),

                        DateTimePicker::make('ends_at')
                            ->label(__('Fin d’accès')),

                        DateTimePicker::make('approved_at')
                            ->label(__('Abonnement validé le'))
                            ->disabled()
                            ->dehydrated(false),

                        DateTimePicker::make('cancelled_at')
                            ->label(__('Abonnement annulé le'))
                            ->disabled()
                            ->dehydrated(false),

                        Textarea::make('admin_notes')
                            ->label(__('Notes internes'))
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
