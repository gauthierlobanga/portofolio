<?php

namespace App\Filament\Resources\CareerOpportunities\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CareerOpportunityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('created_by'),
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
                TextInput::make('required_skills'),
                DateTimePicker::make('published_at'),
                DateTimePicker::make('expires_at'),
            ]);
    }
}
