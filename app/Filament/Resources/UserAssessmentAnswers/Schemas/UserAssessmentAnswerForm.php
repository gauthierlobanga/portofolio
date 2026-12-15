<?php

namespace App\Filament\Resources\UserAssessmentAnswers\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class UserAssessmentAnswerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('user_assessment_attempt_id')
                    ->required(),
                TextInput::make('assessment_question_id')
                    ->required(),
                Textarea::make('answer_text')
                    ->columnSpanFull(),
                Textarea::make('justification_text')
                    ->label('Justification de la réponse')
                    ->rows(3)
                    ->columnSpanFull(),
                TextInput::make('file_path'),
                Toggle::make('is_correct'),
                TextInput::make('points_awarded')
                    ->numeric(),
            ]);
    }
}
