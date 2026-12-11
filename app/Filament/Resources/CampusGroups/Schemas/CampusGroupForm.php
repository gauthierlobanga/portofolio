<?php

namespace App\Filament\Resources\CampusGroups\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CampusGroupForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('created_by')
                    ->label('Créé par')
                    ->relationship('creator', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('name')
                    ->label('Nom du groupe')
                    ->required()
                    ->maxLength(120),
                Textarea::make('description')
                    ->columnSpanFull(),
                FileUpload::make('avatar_path')
                    ->label('Avatar du groupe')
                    ->image()
                    ->disk('public')
                    ->directory('campus/groups/avatars')
                    ->visibility('public'),
                FileUpload::make('cover_path')
                    ->label('Image de couverture')
                    ->image()
                    ->disk('public')
                    ->directory('campus/groups/covers')
                    ->visibility('public'),
                DateTimePicker::make('starts_at'),
                Toggle::make('is_active')
                    ->label('Groupe actif')
                    ->required(),
            ]);
    }
}
