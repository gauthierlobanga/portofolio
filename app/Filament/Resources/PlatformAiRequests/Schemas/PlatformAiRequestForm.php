<?php

namespace App\Filament\Resources\PlatformAiRequests\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PlatformAiRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                TextInput::make('feature')
                    ->required(),
                TextInput::make('subject_type'),
                TextInput::make('subject_id'),
                Textarea::make('prompt')
                    ->columnSpanFull(),
                Textarea::make('response')
                    ->columnSpanFull(),
                TagsInput::make('citations')
                    ->separator(','),
                TextInput::make('status')
                    ->required()
                    ->default('pending'),
                Select::make('reviewed_by')
                    ->relationship('reviewer', 'name')
                    ->searchable()
                    ->preload(),
                DateTimePicker::make('reviewed_at'),
            ]);
    }
}
