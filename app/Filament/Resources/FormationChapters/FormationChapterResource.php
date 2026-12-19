<?php

namespace App\Filament\Resources\FormationChapters;

use App\Enums\NavigationGroup;
use App\Filament\Resources\FormationChapters\Pages\CreateFormationChapter;
use App\Filament\Resources\FormationChapters\Pages\EditFormationChapter;
use App\Filament\Resources\FormationChapters\Pages\ListFormationChapters;
use App\Filament\Resources\FormationChapters\Schemas\FormationChapterForm;
use App\Filament\Resources\FormationChapters\Tables\FormationChaptersTable;
use App\Models\FormationChapter;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class FormationChapterResource extends Resource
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

    protected static ?string $model = FormationChapter::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    public static function form(Schema $schema): Schema
    {
        return FormationChapterForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FormationChaptersTable::configure($table);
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
            'index' => ListFormationChapters::route('/'),
            'create' => CreateFormationChapter::route('/create'),
            'edit' => EditFormationChapter::route('/{record}/edit'),
        ];
    }
}
