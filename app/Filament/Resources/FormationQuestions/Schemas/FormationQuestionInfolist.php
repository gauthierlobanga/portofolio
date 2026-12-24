<?php

namespace App\Filament\Resources\FormationQuestions\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class FormationQuestionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('id')
                    ->label('ID'),
                TextEntry::make('formation_module_id'),
                TextEntry::make('user.name')
                    ->label('User'),
                TextEntry::make('title'),
                TextEntry::make('body')
                    ->columnSpanFull(),
                TextEntry::make('ai_answer')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('ai_answered_at')
                    ->dateTime()
                    ->placeholder('-'),
                IconEntry::make('is_resolved')
                    ->boolean(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
                IconEntry::make('is_hidden')
                    ->boolean(),
            ]);
    }
}
