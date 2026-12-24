<?php

namespace App\Filament\Resources\ModuleProjects;

use App\Enums\NavigationGroup;
use App\Filament\Resources\ModuleProjects\Pages\CreateModuleProject;
use App\Filament\Resources\ModuleProjects\Pages\EditModuleProject;
use App\Filament\Resources\ModuleProjects\Pages\ListModuleProjects;
use App\Filament\Resources\ModuleProjects\RelationManagers\SubmissionsRelationManager;
use App\Filament\Resources\ModuleProjects\Schemas\ModuleProjectForm;
use App\Filament\Resources\ModuleProjects\Tables\ModuleProjectsTable;
use App\Models\ModuleProject;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ModuleProjectResource extends Resource
{
    protected static ?string $navigationLabel = 'Projets de module';

    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Content;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCodeBracketSquare;

    protected static ?int $navigationSort = 6;

    protected static ?string $modelLabel = 'projet de module';

    protected static ?string $pluralModelLabel = 'projets de module';

    protected static ?string $model = ModuleProject::class;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return ModuleProjectForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ModuleProjectsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            SubmissionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListModuleProjects::route('/'),
            'create' => CreateModuleProject::route('/create'),
            'edit' => EditModuleProject::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return static::getModel()::count() > 10 ? 'success' : 'warning';
    }
}
