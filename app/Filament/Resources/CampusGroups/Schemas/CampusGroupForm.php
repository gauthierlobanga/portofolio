<?php

namespace App\Filament\Resources\CampusGroups\Schemas;

use App\Models\CampusGroup;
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
                Select::make('visibility')
                    ->label('Visibilité')
                    ->options(CampusGroup::visibilityOptions())
                    ->default(CampusGroup::VISIBILITY_PUBLIC)
                    ->required()
                    ->helperText('Un groupe privé est masqué dans l’espace Campus. Ses membres sont ajoutés par un responsable.'),
                Select::make('join_policy')
                    ->label('Adhésion')
                    ->options(CampusGroup::joinPolicyOptions())
                    ->default(CampusGroup::JOIN_POLICY_OPEN)
                    ->required()
                    ->helperText('La règle s’applique aux groupes publics. Les demandes en attente doivent être approuvées dans la gestion de communauté.'),
                FileUpload::make('avatar_path')
                    ->label('Avatar du groupe')
                    ->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(2048)
                    ->disk('local')
                    ->directory('campus/groups/avatars')
                    ->visibility('private'),
                FileUpload::make('cover_path')
                    ->label('Image de couverture')
                    ->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(5120)
                    ->disk('local')
                    ->directory('campus/groups/covers')
                    ->visibility('private'),
                DateTimePicker::make('starts_at'),
                Toggle::make('is_active')
                    ->label('Groupe actif')
                    ->required(),
            ]);
    }
}
