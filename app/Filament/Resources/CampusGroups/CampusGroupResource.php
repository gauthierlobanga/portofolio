<?php

namespace App\Filament\Resources\CampusGroups;

use App\Enums\NavigationGroup;
use App\Filament\Resources\CampusGroups\Pages\CreateCampusGroup;
use App\Filament\Resources\CampusGroups\Pages\EditCampusGroup;
use App\Filament\Resources\CampusGroups\Pages\ListCampusGroups;
use App\Filament\Resources\CampusGroups\Pages\ViewCampusGroup;
use App\Filament\Resources\CampusGroups\Schemas\CampusGroupForm;
use App\Filament\Resources\CampusGroups\Schemas\CampusGroupInfolist;
use App\Filament\Resources\CampusGroups\Tables\CampusGroupsTable;
use App\Models\CampusGroup;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CampusGroupResource extends Resource
{
    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Communication;

    protected static ?string $navigationLabel = 'Groupes Campus';

    protected static ?string $modelLabel = 'groupe Campus';

    protected static ?string $pluralModelLabel = 'groupes Campus';

    protected static ?int $navigationSort = 30;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $model = CampusGroup::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return static::getModel()::count() > 10 ? 'success' : 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return CampusGroupForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CampusGroupInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CampusGroupsTable::configure($table);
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
            'index' => ListCampusGroups::route('/'),
            'create' => CreateCampusGroup::route('/create'),
            'view' => ViewCampusGroup::route('/{record}'),
            'edit' => EditCampusGroup::route('/{record}/edit'),
        ];
    }
}
