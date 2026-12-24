<?php

namespace App\Filament\Resources\CampusProjects\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class CampusProjectInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('id')
                    ->label('ID'),
                TextEntry::make('user_id'),
                TextEntry::make('academicSupervisor.name')
                    ->label('Academic supervisor')
                    ->placeholder('-'),
                TextEntry::make('technicalSupervisor.name')
                    ->label('Technical supervisor')
                    ->placeholder('-'),
                TextEntry::make('title')
                    ->placeholder('-'),
                TextEntry::make('abstract')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('phase'),
                TextEntry::make('status'),
                TextEntry::make('defense_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('similarity_percent')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('submission_url')
                    ->placeholder('-'),
                TextEntry::make('submitted_at')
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
