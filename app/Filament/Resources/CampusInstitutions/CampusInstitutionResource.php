<?php

namespace App\Filament\Resources\CampusInstitutions;

use App\Enums\NavigationGroup;
use App\Filament\Resources\CampusInstitutions\Pages\CreateCampusInstitution;
use App\Filament\Resources\CampusInstitutions\Pages\EditCampusInstitution;
use App\Filament\Resources\CampusInstitutions\Pages\ListCampusInstitutions;
use App\Filament\Resources\CampusInstitutions\Schemas\CampusInstitutionForm;
use App\Filament\Resources\CampusInstitutions\Tables\CampusInstitutionsTable;
use App\Models\CampusInstitution;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CampusInstitutionResource extends Resource
{
    protected static ?string $model = CampusInstitution::class;

    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Communication;

    protected static ?string $navigationLabel = 'Établissements Campus';

    protected static ?string $modelLabel = 'établissement Campus';

    protected static ?string $pluralModelLabel = 'établissements Campus';

    protected static ?int $navigationSort = 31;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static ?string $recordTitleAttribute = 'label';

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::query()->count();
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return static::getModel()::count() > 10 ? 'success' : 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return CampusInstitutionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CampusInstitutionsTable::configure($table);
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
            'index' => ListCampusInstitutions::route('/'),
            'create' => CreateCampusInstitution::route('/create'),
            'edit' => EditCampusInstitution::route('/{record}/edit'),
        ];
    }
}
