<?php

namespace App\Filament\Resources\FormationQuestionReplies\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class FormationQuestionReplyInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('id')
                    ->label('ID'),
                TextEntry::make('formation_question_id'),
                TextEntry::make('user.name')
                    ->label('User'),
                TextEntry::make('body')
                    ->columnSpanFull(),
                IconEntry::make('is_best_answer')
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
