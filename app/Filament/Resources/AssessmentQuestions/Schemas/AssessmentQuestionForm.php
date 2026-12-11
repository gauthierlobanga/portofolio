<?php

namespace App\Filament\Resources\AssessmentQuestions\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class AssessmentQuestionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('assessment_id')
                    ->relationship('assessment', 'title')
                    ->required(),
                Textarea::make('question_text')
                    ->required()
                    ->columnSpanFull(),
                Select::make('type')
                    ->options(['multiple_choice' => 'Choix multiple', 'text' => 'Réponse libre', 'code_editor' => 'Code'])
                    ->default('text')
                    ->required(),
                TextInput::make('points')
                    ->required()
                    ->numeric()
                    ->default(1),
                Textarea::make('accepted_answers')
                    ->columnSpanFull(),
                Textarea::make('code_test_input')
                    ->columnSpanFull(),
                Textarea::make('expected_output')
                    ->columnSpanFull(),
                TextInput::make('sort_order')
                    ->required()
                    ->numeric()
                    ->default(0),
            ]);
    }
}
