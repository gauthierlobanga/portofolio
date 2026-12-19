<?php

namespace App\Filament\Resources\Skills\Schemas;

use App\Filament\Components\LocalizedContentTranslationsSection;
use App\Filament\Resources\SkillCategories\Schemas\SkillCategoryForm;
use App\Models\Skill;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Slider;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SkillForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Informations principales')
                    ->description('Définissez le nom et la catégorie de la compétence.')
                    ->icon('heroicon-o-identification')
                    ->schema([
                        Grid::make(2) // nom + catégorie côte à côte sur écran large
                            ->schema([
                                TextInput::make('name')
                                    ->label('Nom de la compétence')
                                    ->required()
                                    ->maxLength(100)
                                    ->placeholder('Ex. : Laravel, React, Docker')
                                    ->helperText('Le nom affiché sur votre portfolio.'),
                                TextInput::make('category')
                                    ->label('Spécialité affichée')
                                    ->maxLength(100)
                                    ->placeholder('Frontend, Backend, DevOps…')
                                    ->helperText('Libellé utilisé dans les filtres historiques du portfolio.'),
                                Select::make('skill_category_id')
                                    ->label('Catégorie')
                                    ->relationship('categorySkill', 'name')
                                    ->required()
                                    ->searchable()
                                    ->preload()
                                    ->createOptionForm([
                                        TextInput::make('name')
                                            ->label('Nom de la catégorie')
                                            ->required()
                                            ->maxLength(100),
                                        ColorPicker::make('color')
                                            ->label('Couleur')
                                            ->default('#6b7280'),
                                        Select::make('icon')
                                            ->label('Icône')
                                            ->options(
                                                SkillCategoryForm::heroiconOptions()
                                            )
                                            ->searchable(),
                                    ])
                                    ->placeholder('Choisissez ou créez une catégorie'),
                            ]),
                    ]),

                Section::make('Niveau de maîtrise')
                    ->description('Indiquez votre niveau actuel pour cette compétence.')
                    ->icon('heroicon-o-chart-bar')
                    ->schema([
                        Slider::make('level')
                            ->label('Pourcentage de maîtrise')
                            ->minValue(0)
                            ->maxValue(100)
                            ->step(5)
                            ->default(50)
                            ->required()
                            ->helperText('Glissez pour ajuster.')
                            ->hint(fn ($state) => $state.'%')
                            ->columnSpanFull(),
                    ]),

                Section::make('Logo officiel de la technologie')
                    ->description('Téléversez un logo localement ou indiquez son lien officiel en ligne (PNG ou WEBP).')
                    ->icon('heroicon-o-photo')
                    ->schema([
                        SpatieMediaLibraryFileUpload::make('icon')
                            ->label('Logo local (téléversement)')
                            ->collection('icon')
                            ->image()
                            ->acceptedFileTypes(['image/png', 'image/webp'])
                            ->imageEditor()
                            ->disk('public')
                            ->directory('skills/icons')
                            ->visibility('public')
                            ->maxSize(2048)
                            ->helperText('Prioritaire s’il est fourni. Format recommandé : PNG ou WEBP, max 2 Mo.')
                            ->columnSpanFull(),
                        TextInput::make('logo_url')
                            ->label('Lien du logo en ligne (URL)')
                            ->url()
                            ->maxLength(500)
                            ->placeholder('https://cdn.simpleicons.org/laravel/FF2D20')
                            ->helperText('Utilisé si aucun logo local n’est téléversé.')
                            ->columnSpanFull(),
                    ]),
                LocalizedContentTranslationsSection::make(Skill::class),
            ]);
    }
}
