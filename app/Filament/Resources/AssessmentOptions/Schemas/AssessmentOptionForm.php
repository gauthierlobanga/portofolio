<?php

namespace App\Filament\Resources\AssessmentOptions\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class AssessmentOptionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('assessment_question_id')
                    ->label('Question')
                    ->relationship('question', 'question_text')
                    ->searchable()
                    ->preload()
                    ->required(),
                Textarea::make('option_text')
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('sort_order')
                    ->label('Ordre d’affichage')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->default(0),
                Toggle::make('is_correct')
                    ->required(),
            ]);
    }
}
