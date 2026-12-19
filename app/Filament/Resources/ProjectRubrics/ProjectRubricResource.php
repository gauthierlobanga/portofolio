<?php

namespace App\Filament\Resources\ProjectRubrics;

use App\Filament\Resources\ProjectRubrics\Pages\CreateProjectRubric;
use App\Filament\Resources\ProjectRubrics\Pages\EditProjectRubric;
use App\Filament\Resources\ProjectRubrics\Pages\ListProjectRubrics;
use App\Filament\Resources\ProjectRubrics\Schemas\ProjectRubricForm;
use App\Filament\Resources\ProjectRubrics\Tables\ProjectRubricsTable;
use App\Models\ProjectRubric;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ProjectRubricResource extends Resource
{
    protected static ?string $model = ProjectRubric::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return ProjectRubricForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProjectRubricsTable::configure($table);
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
            'index' => ListProjectRubrics::route('/'),
            'create' => CreateProjectRubric::route('/create'),
            'edit' => EditProjectRubric::route('/{record}/edit'),
        ];
    }
}
