<?php

namespace App\Filament\Resources\CodeSubmissions\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class CodeSubmissionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('user.name')
                    ->label('Apprenant')
                    ->placeholder('-'),
                TextEntry::make('assessment.title')
                    ->label('Évaluation')
                    ->placeholder('-'),
                TextEntry::make('question.question_text')
                    ->label('Question')
                    ->placeholder('-'),
                TextEntry::make('language')
                    ->placeholder('-'),
                IconEntry::make('passed')
                    ->boolean()
                    ->placeholder('-'),
                TextEntry::make('status')->badge(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
