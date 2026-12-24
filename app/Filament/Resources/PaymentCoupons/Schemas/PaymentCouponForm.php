<?php

namespace App\Filament\Resources\PaymentCoupons\Schemas;

use App\Models\Formation;
use App\Models\PaymentCoupon;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class PaymentCouponForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Code promotionnel')
                    ->columns(2)
                    ->schema([
                        TextInput::make('code')
                            ->label(__('Code'))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(64),

                        TextInput::make('name')
                            ->label(__('Libellé'))
                            ->required()
                            ->maxLength(255),

                        Select::make('discount_type')
                            ->label(__('Type de remise'))
                            ->options([
                                PaymentCoupon::TYPE_PERCENT => __('Pourcentage (%)'),
                                PaymentCoupon::TYPE_FIXED => __('Montant fixe'),
                            ])
                            ->required()
                            ->default(PaymentCoupon::TYPE_PERCENT)
                            ->live(),

                        Select::make('currency')
                            ->label(__('Devise de la remise fixe'))
                            ->options(fn (Get $get): array => Formation::currencyOptions($get('currency')))
                            ->required(fn (Get $get): bool => $get('discount_type') === PaymentCoupon::TYPE_FIXED)
                            ->default('USD')
                            ->native(false)
                            ->visible(fn (Get $get): bool => $get('discount_type') === PaymentCoupon::TYPE_FIXED),

                        TextInput::make('discount_value')
                            ->label(__('Valeur'))
                            ->numeric()
                            ->required()
                            ->minValue(0.01),

                        Select::make('applies_to')
                            ->label(__('Périmètre'))
                            ->options(PaymentCoupon::targetOptions())
                            ->required()
                            ->default(PaymentCoupon::TARGET_ALL),

                        TextInput::make('min_amount')
                            ->label(__('Montant minimum'))
                            ->numeric()
                            ->nullable(),

                        TextInput::make('max_uses')
                            ->label(__('Limite d’utilisations'))
                            ->numeric()
                            ->nullable(),

                        Select::make('user_id')
                            ->label(__('Réservé à un utilisateur (optionnel)'))
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        DateTimePicker::make('starts_at')
                            ->label(__('Valide à partir du'))
                            ->native(false)
                            ->seconds(false)
                            ->helperText(__('Sans date, le coupon est immédiatement disponible.')),

                        DateTimePicker::make('expires_at')
                            ->label(__('Expire le'))
                            ->native(false)
                            ->seconds(false)
                            ->helperText(__('Le code devient inutilisable à cette date et heure. Laissez vide pour ne pas définir d’expiration.')),

                        Toggle::make('is_active')
                            ->label(__('Actif'))
                            ->default(true),
                    ]),
            ]);
    }
}
