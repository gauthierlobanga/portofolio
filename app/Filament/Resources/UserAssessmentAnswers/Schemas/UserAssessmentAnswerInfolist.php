<?php

namespace App\Filament\Resources\UserAssessmentAnswers\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class UserAssessmentAnswerInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('attempt.user.name')
                    ->label('Apprenant'),
                TextEntry::make('question.question_text')
                    ->label('Question')
                    ->columnSpanFull(),
                TextEntry::make('answer_text')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('justification_text')
                    ->label('Justification')
                    ->placeholder('-')
                    ->columnSpanFull(),
                IconEntry::make('is_correct')
                    ->boolean()
                    ->placeholder('-'),
                TextEntry::make('points_awarded')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
