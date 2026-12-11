<?php

namespace App\Filament\Resources\RewardTransactions\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class RewardTransactionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                TextInput::make('points')
                    ->required()
                    ->numeric(),
                TextInput::make('balance_after')
                    ->required()
                    ->numeric(),
                TextInput::make('action_type')
                    ->required(),
                TextInput::make('idempotency_key'),
                TextInput::make('source_type'),
                TextInput::make('source_id'),
                TextInput::make('description')
                    ->required(),
            ]);
    }
}
