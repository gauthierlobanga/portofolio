<?php

namespace App\Filament\Resources\FormationLessons;

use App\Enums\NavigationGroup;
use App\Filament\Resources\FormationLessons\Pages\CreateFormationLesson;
use App\Filament\Resources\FormationLessons\Pages\EditFormationLesson;
use App\Filament\Resources\FormationLessons\Pages\ListFormationLessons;
use App\Filament\Resources\FormationLessons\Schemas\FormationLessonForm;
use App\Filament\Resources\FormationLessons\Tables\FormationLessonsTable;
use App\Models\FormationLesson;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class FormationLessonResource extends Resource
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

    protected static ?string $model = FormationLesson::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPlayCircle;

    public static function form(Schema $schema): Schema
    {
        return FormationLessonForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FormationLessonsTable::configure($table);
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
            'index' => ListFormationLessons::route('/'),
            'create' => CreateFormationLesson::route('/create'),
            'edit' => EditFormationLesson::route('/{record}/edit'),
        ];
    }
}
