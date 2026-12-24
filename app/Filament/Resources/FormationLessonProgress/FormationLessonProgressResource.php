<?php

namespace App\Filament\Resources\FormationLessonProgress;

use App\Enums\NavigationGroup;
use App\Filament\Resources\FormationLessonProgress\Pages\CreateFormationLessonProgress;
use App\Filament\Resources\FormationLessonProgress\Pages\EditFormationLessonProgress;
use App\Filament\Resources\FormationLessonProgress\Pages\ListFormationLessonProgress;
use App\Filament\Resources\FormationLessonProgress\Schemas\FormationLessonProgressForm;
use App\Filament\Resources\FormationLessonProgress\Tables\FormationLessonProgressTable;
use App\Models\FormationLessonProgress;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class FormationLessonProgressResource extends Resource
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

    protected static ?string $model = FormationLessonProgress::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    public static function form(Schema $schema): Schema
    {
        return FormationLessonProgressForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FormationLessonProgressTable::configure($table);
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
            'index' => ListFormationLessonProgress::route('/'),
            'create' => CreateFormationLessonProgress::route('/create'),
            'edit' => EditFormationLessonProgress::route('/{record}/edit'),
        ];
    }
}
