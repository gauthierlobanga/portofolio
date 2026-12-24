<?php

namespace App\Filament\Resources\AssessmentQuestions\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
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
                    ->required()
                    ->live()
                    ->afterStateUpdated(function (Set $set, ?string $state): void {
                        if ($state !== 'multiple_choice') {
                            $set('allows_multiple_answers', false);
                        }
                    }),
                Toggle::make('allows_multiple_answers')
                    ->label('Autoriser plusieurs bonnes réponses')
                    ->helperText('L’apprenant devra sélectionner toutes les options correctes.')
                    ->default(false)
                    ->visible(fn (Get $get): bool => $get('type') === 'multiple_choice'),
                Toggle::make('allows_justification')
                    ->label('Demander une justification')
                    ->helperText('Ajoute une zone de texte pour expliquer la réponse.')
                    ->default(false)
                    ->live()
                    ->afterStateUpdated(function (Set $set, ?bool $state): void {
                        if (! $state) {
                            $set('requires_justification', false);
                        }
                    }),
                Toggle::make('requires_justification')
                    ->label('Rendre la justification obligatoire')
                    ->default(false)
                    ->visible(fn (Get $get): bool => (bool) $get('allows_justification')),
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
