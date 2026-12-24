<?php

namespace App\Filament\Resources\LearningQuestionBankItems\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class LearningQuestionBankItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('learning_question_bank_id')
                    ->relationship('bank', 'title')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('assessment_question_id')
                    ->relationship('question', 'id')
                    ->searchable()
                    ->preload(),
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
