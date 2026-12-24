<?php

namespace App\Filament\Resources\CampusCohorts;

use App\Enums\NavigationGroup;
use App\Filament\Resources\CampusCohorts\Pages\CreateCampusCohort;
use App\Filament\Resources\CampusCohorts\Pages\EditCampusCohort;
use App\Filament\Resources\CampusCohorts\Pages\ListCampusCohorts;
use App\Filament\Resources\CampusCohorts\Schemas\CampusCohortForm;
use App\Filament\Resources\CampusCohorts\Tables\CampusCohortsTable;
use App\Models\CampusCohort;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CampusCohortResource extends Resource
{
    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Campus;

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return static::getModel()::count() > 10 ? 'success' : 'warning';
    }

    protected static ?string $model = CampusCohort::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    public static function form(Schema $schema): Schema
    {
        return CampusCohortForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CampusCohortsTable::configure($table);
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
            'index' => ListCampusCohorts::route('/'),
            'create' => CreateCampusCohort::route('/create'),
            'edit' => EditCampusCohort::route('/{record}/edit'),
        ];
    }
}
