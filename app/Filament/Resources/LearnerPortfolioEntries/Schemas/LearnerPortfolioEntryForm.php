<?php

namespace App\Filament\Resources\LearnerPortfolioEntries\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class LearnerPortfolioEntryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('learner_portfolio_id')
                    ->required(),
                TextInput::make('entry_type')
                    ->required(),
                TextInput::make('title')
                    ->required(),
                Textarea::make('description')
                    ->columnSpanFull(),
                TextInput::make('url')
                    ->url(),
                TextInput::make('metadata'),
                DateTimePicker::make('verified_at'),
            ]);
    }
}
