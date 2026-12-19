<?php

namespace App\Filament\Resources\ProjectRubricCriteria;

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
    protected static ?string $model = ProjectRubricCriterion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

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
