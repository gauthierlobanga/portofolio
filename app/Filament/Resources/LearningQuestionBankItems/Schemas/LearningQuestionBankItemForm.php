<?php

namespace App\Filament\Resources\LearningQuestionBankItems\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class LearningQuestionBankItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('learning_question_bank_id')
                    ->required(),
                TextInput::make('assessment_question_id'),
                TextInput::make('skill'),
                TextInput::make('difficulty')
                    ->required()
                    ->default('medium'),
                TextInput::make('weight')
                    ->required()
                    ->numeric()
                    ->default(1),
            ]);
    }
}
