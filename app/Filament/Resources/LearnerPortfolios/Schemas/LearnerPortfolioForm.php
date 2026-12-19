<?php

namespace App\Filament\Resources\LearnerPortfolios\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class LearnerPortfolioForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                TextInput::make('slug')
                    ->required(),
                Textarea::make('headline')
                    ->columnSpanFull(),
                Textarea::make('bio')
                    ->columnSpanFull(),
                Toggle::make('is_public')
                    ->required(),
                Toggle::make('career_ready')
                    ->required(),
                DateTimePicker::make('career_ready_at'),
            ]);
    }
}
