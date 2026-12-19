<?php

namespace App\Filament\Resources\ProjectRubricCriteria;

use App\Enums\NavigationGroup;
use App\Filament\Resources\ProjectRubricCriteria\Pages\CreateProjectRubricCriterion;
use App\Filament\Resources\ProjectRubricCriteria\Pages\EditProjectRubricCriterion;
use App\Filament\Resources\ProjectRubricCriteria\Pages\ListProjectRubricCriteria;
use App\Filament\Resources\ProjectRubricCriteria\Schemas\ProjectRubricCriterionForm;
use App\Filament\Resources\ProjectRubricCriteria\Tables\ProjectRubricCriteriaTable;
use App\Models\ProjectRubricCriterion;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ProjectRubricCriterionResource extends Resource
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

    protected static ?string $model = ProjectRubricCriterion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    public static function form(Schema $schema): Schema
    {
        return ProjectRubricCriterionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProjectRubricCriteriaTable::configure($table);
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
            'index' => ListProjectRubricCriteria::route('/'),
            'create' => CreateProjectRubricCriterion::route('/create'),
            'edit' => EditProjectRubricCriterion::route('/{record}/edit'),
        ];
    }
}
