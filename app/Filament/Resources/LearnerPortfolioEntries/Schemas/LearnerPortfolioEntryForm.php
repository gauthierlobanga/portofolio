<?php

namespace App\Filament\Resources\LearnerPortfolioEntries\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class LearnerPortfolioEntryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('learner_portfolio_id')
                    ->relationship('portfolio', 'slug')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('entry_type')
                    ->required(),
                TextInput::make('title')
                    ->required(),
                Textarea::make('description')
                    ->columnSpanFull(),
                TextInput::make('url')
                    ->url(),
                KeyValue::make('metadata')
                    ->keyLabel('Propriété')
                    ->valueLabel('Valeur'),
                DateTimePicker::make('verified_at'),
            ]);
    }
}
