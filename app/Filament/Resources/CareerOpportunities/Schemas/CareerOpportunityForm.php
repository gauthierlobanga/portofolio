<?php

namespace App\Filament\Resources\CareerOpportunities\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CareerOpportunityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('created_by')
                    ->relationship('creator', 'name')
                    ->searchable()
                    ->preload(),
                TextInput::make('title')
                    ->required(),
                TextInput::make('company')
                    ->required(),
                TextInput::make('type')
                    ->required(),
                Textarea::make('description')
                    ->columnSpanFull(),
                TextInput::make('location'),
                TextInput::make('apply_url')
                    ->url(),
                TagsInput::make('required_skills')
                    ->separator(','),
                DateTimePicker::make('published_at'),
                DateTimePicker::make('expires_at'),
            ]);
    }
}
