<?php

namespace App\Filament\Resources\CodeSubmissions\Schemas;

use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CodeSubmissionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name'),
                Select::make('assessment_id')
                    ->relationship('assessment', 'title'),
                TextInput::make('assessment_question_id'),
                TextInput::make('user_assessment_attempt_id'),
                Textarea::make('source_code')
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('language'),
                Textarea::make('run_output')
                    ->columnSpanFull(),
                Toggle::make('passed'),
                KeyValue::make('test_results')
                    ->label('Résultats des tests')
                    ->keyLabel('Test')
                    ->valueLabel('Résultat')
                    ->columnSpanFull(),
                TextInput::make('judge0_token')
                    ->label('Jeton de soumission Judge0')
                    ->disabled()
                    ->dehydrated(false)
                    ->columnSpanFull(),
                TextInput::make('status')
                    ->required()
                    ->default('pending'),
            ]);
    }
}
