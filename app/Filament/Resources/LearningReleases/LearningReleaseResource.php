<?php

namespace App\Filament\Resources\LearningReleases;

use App\Enums\NavigationGroup;
use App\Filament\Resources\LearningReleases\Pages\CreateLearningRelease;
use App\Filament\Resources\LearningReleases\Pages\EditLearningRelease;
use App\Filament\Resources\LearningReleases\Pages\ListLearningReleases;
use App\Filament\Resources\LearningReleases\Schemas\LearningReleaseForm;
use App\Filament\Resources\LearningReleases\Tables\LearningReleasesTable;
use App\Models\LearningRelease;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class LearningReleaseResource extends Resource
{
    protected static ?string $model = LearningRelease::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?string $navigationLabel = 'Nouveautés & guides';

    protected static ?string $modelLabel = 'nouveauté';

    protected static ?string $pluralModelLabel = 'nouveautés & guides';

    protected static string|\UnitEnum|null $navigationGroup = NavigationGroup::Campus;

    protected static ?int $navigationSort = 90;

    public static function form(Schema $schema): Schema
    {
        return LearningReleaseForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LearningReleasesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLearningReleases::route('/'),
            'create' => CreateLearningRelease::route('/create'),
            'edit' => EditLearningRelease::route('/{record}/edit'),
        ];
    }
}
