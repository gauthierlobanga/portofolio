<?php

namespace App\Filament\Resources\CampusJournalEntries\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class CampusJournalEntryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('student_id')
                    ->label('Apprenant')
                    ->relationship('student', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('author_id')
                    ->label('Auteur')
                    ->relationship('author', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('campus_project_id')
                    ->label('Projet Campus')
                    ->relationship('project', 'title')
                    ->searchable()
                    ->preload(),
                Textarea::make('content')
                    ->required()
                    ->columnSpanFull(),
                Select::make('visibility')
                    ->options(['shared' => 'Partagé', 'private' => 'Privé'])
                    ->required()
                    ->default('shared'),
            ]);
    }
}
