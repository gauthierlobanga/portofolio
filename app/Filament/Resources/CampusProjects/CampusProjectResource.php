<?php

namespace App\Filament\Resources\CampusProjects;

use App\Enums\NavigationGroup;
use App\Filament\Resources\CampusProjects\Pages\CreateCampusProject;
use App\Filament\Resources\CampusProjects\Pages\EditCampusProject;
use App\Filament\Resources\CampusProjects\Pages\ListCampusProjects;
use App\Filament\Resources\CampusProjects\Pages\ViewCampusProject;
use App\Filament\Resources\CampusProjects\Schemas\CampusProjectForm;
use App\Filament\Resources\CampusProjects\Schemas\CampusProjectInfolist;
use App\Filament\Resources\CampusProjects\Tables\CampusProjectsTable;
use App\Models\CampusProject;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CampusProjectResource extends Resource
{
    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Communication;

    protected static ?string $navigationLabel = 'Projets Campus';

    protected static ?string $modelLabel = 'projet Campus';

    protected static ?string $pluralModelLabel = 'projets Campus';

    protected static ?int $navigationSort = 33;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $model = CampusProject::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolder;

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
        return CampusProjectForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CampusProjectInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CampusProjectsTable::configure($table);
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
            'index' => ListCampusProjects::route('/'),
            'create' => CreateCampusProject::route('/create'),
            'view' => ViewCampusProject::route('/{record}'),
            'edit' => EditCampusProject::route('/{record}/edit'),
        ];
    }
}
