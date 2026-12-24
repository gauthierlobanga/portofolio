<?php

namespace App\Filament\Resources\SkillCategories;

use App\Enums\NavigationGroup;
use App\Filament\Resources\SkillCategories\Pages\CreateSkillCategory;
use App\Filament\Resources\SkillCategories\Pages\EditSkillCategory;
use App\Filament\Resources\SkillCategories\Pages\ListSkillCategories;
use App\Filament\Resources\SkillCategories\Schemas\SkillCategoryForm;
use App\Filament\Resources\SkillCategories\Tables\SkillCategoriesTable;
use App\Models\SkillCategory;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class SkillCategoryResource extends Resource
{
    protected static ?string $navigationLabel = 'Catégories de compétences';

    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Portfolio;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    protected static ?int $navigationSort = 7;

    protected static ?string $modelLabel = 'catégorie de compétence';

    protected static ?string $pluralModelLabel = 'catégories de compétences';

    protected static ?string $model = SkillCategory::class;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return SkillCategoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SkillCategoriesTable::configure($table);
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
            'index' => ListSkillCategories::route('/'),
            'create' => CreateSkillCategory::route('/create'),
            'edit' => EditSkillCategory::route('/{record}/edit'),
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
