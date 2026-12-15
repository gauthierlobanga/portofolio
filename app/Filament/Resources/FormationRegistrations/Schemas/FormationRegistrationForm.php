<?php

namespace App\Filament\Resources\FormationRegistrations\Schemas;

use App\Models\FormationRegistration;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class FormationRegistrationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Participant et formation')
                    ->columnSpan(1)
                    ->schema([
                        Select::make('formation_id')
                            ->label('Formation')
                            ->relationship('formation', 'title')
                            ->searchable()
                            ->preload()
                            ->disabled()
                            ->dehydrated(false)
                            ->required(),

                        Select::make('user_id')
                            ->label('Participant')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->disabled()
                            ->dehydrated(false)
                            ->required(),

                        Textarea::make('message')
                            ->label('Message du participant')
                            ->rows(5)
                            ->disabled()
                            ->dehydrated(false),
                    ]),

                Section::make('Suivi')
                    ->columnSpan(1)
                    ->schema([
                        Select::make('status')
                            ->label('Statut')
                            ->options(FormationRegistration::statusOptions())
                            ->disabled()
                            ->dehydrated(false),

                        Grid::make(2)
                            ->schema([
                                TextInput::make('amount')
                                    ->label('Montant')
                                    ->numeric()
                                    ->disabled()
                                    ->dehydrated(false),

                                TextInput::make('currency')
                                    ->label('Devise')
                                    ->disabled()
                                    ->dehydrated(false),
                            ]),

                        Select::make('payment_status')
                            ->label('Paiement')
                            ->options(FormationRegistration::paymentStatusOptions())
                            ->required(),

                        Select::make('coupon_id')
                            ->label('Code promotionnel appliqué')
                            ->relationship('coupon', 'code')
                            ->disabled()
                            ->dehydrated(false),

                        TextInput::make('discount_amount')
                            ->label('Réduction')
                            ->numeric()
                            ->disabled()
                            ->dehydrated(false),

                        TextInput::make('payment_method')
                            ->label('Moyen de paiement')
                            ->disabled()
                            ->dehydrated(false),

                        TextInput::make('payment_provider')
                            ->label('Canal de paiement')
                            ->disabled()
                            ->dehydrated(false),

                        TextInput::make('invoice_number')
                            ->label('Numéro de facture')
                            ->disabled()
                            ->dehydrated(false),

                        TextInput::make('payment_reference')
                            ->label('Référence de paiement')
                            ->maxLength(255),

                        Select::make('attendance_status')
                            ->label('Présence')
                            ->options(FormationRegistration::attendanceStatusOptions())
                            ->required(),

                        DateTimePicker::make('terms_accepted_at')
                            ->label('Conditions acceptées le')
                            ->native(false)
                            ->disabled()
                            ->dehydrated(false),

                        DateTimePicker::make('approved_at')
                            ->label('Approuvée le')
                            ->native(false)
                            ->disabled()
                            ->dehydrated(false),

                        DateTimePicker::make('cancelled_at')
                            ->label('Annulée le')
                            ->native(false)
                            ->disabled()
                            ->dehydrated(false),

                        DateTimePicker::make('access_expires_at')
                            ->label('Fin d’accès personnalisée')
                            ->native(false),

                        DateTimePicker::make('access_expiry_reminded_at')
                            ->label('Rappel d’expiration envoyé le')
                            ->native(false)
                            ->disabled()
                            ->dehydrated(false),

                        DateTimePicker::make('in_person_session_reminded_at')
                            ->label('Rappel de séance envoyé le')
                            ->native(false)
                            ->disabled()
                            ->dehydrated(false),
                    ]),

                Section::make('Notes administratives')
                    ->columnSpanFull()
                    ->schema([
                        Textarea::make('admin_notes')
                            ->label('Notes')
                            ->rows(5)
                            ->maxLength(5000)
                            ->columnSpanFull(),
                    ]),

                Section::make('Données d’inscription')
                    ->description('Informations transmises lors de la demande.')
                    ->collapsed()
                    ->columnSpanFull()
                    ->schema([
                        KeyValue::make('registration_details')
                            ->label('Réponses complémentaires')
                            ->keyLabel('Question')
                            ->valueLabel('Réponse')
                            ->addActionLabel('Ajouter une information')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
