<?php

namespace App\Filament\Resources\CampusMeetings\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class CampusMeetingInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('id')
                    ->label('ID'),
                TextEntry::make('student.name')
                    ->label('Student'),
                TextEntry::make('trainer.name')
                    ->label('Trainer')
                    ->placeholder('-'),
                TextEntry::make('campus_project_id')
                    ->placeholder('-'),
                TextEntry::make('topic'),
                TextEntry::make('modality'),
                TextEntry::make('requested_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('starts_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('status'),
                TextEntry::make('meeting_url')
                    ->placeholder('-'),
                TextEntry::make('student_note')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('trainer_note')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('cancelled_at')
                    ->dateTime()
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
