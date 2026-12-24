<?php

namespace App\Filament\Resources\AssessmentQuestions\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class AssessmentQuestionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('id')
                    ->label('ID'),
                TextEntry::make('assessment.title')
                    ->label('Assessment'),
                TextEntry::make('question_text')
                    ->columnSpanFull(),
                TextEntry::make('type')
                    ->badge(),
                TextEntry::make('points')
                    ->numeric(),
                TextEntry::make('accepted_answers')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('code_test_input')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('expected_output')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('sort_order')
                    ->numeric(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
