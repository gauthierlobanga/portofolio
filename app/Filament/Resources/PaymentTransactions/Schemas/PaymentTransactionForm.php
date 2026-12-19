<?php

namespace App\Filament\Resources\PaymentTransactions\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PaymentTransactionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload(),
                TextInput::make('provider')
                    ->required(),
                TextInput::make('provider_reference'),
                TextInput::make('paymentable_type'),
                TextInput::make('paymentable_id'),
                TextInput::make('currency')
                    ->required()
                    ->default('USD'),
                TextInput::make('amount')
                    ->required()
                    ->numeric()
                    ->minValue(0),
                TextInput::make('refunded_amount')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->default(0.0),
                TextInput::make('status')
                    ->required()
                    ->default('pending'),
                KeyValue::make('metadata')
                    ->keyLabel('Clé')
                    ->valueLabel('Valeur'),
                DateTimePicker::make('paid_at'),
                DateTimePicker::make('refunded_at'),
            ]);
    }
}
