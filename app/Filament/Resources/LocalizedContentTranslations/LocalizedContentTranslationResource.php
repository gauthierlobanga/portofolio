<?php

namespace App\Filament\Resources\LocalizedContentTranslations;

use App\Enums\NavigationGroup;
use App\Filament\Resources\LocalizedContentTranslations\Pages\EditLocalizedContentTranslation;
use App\Filament\Resources\LocalizedContentTranslations\Pages\ListLocalizedContentTranslations;
use App\Filament\Resources\LocalizedContentTranslations\Pages\ViewLocalizedContentTranslation;
use App\Filament\Resources\LocalizedContentTranslations\Schemas\LocalizedContentTranslationForm;
use App\Filament\Resources\LocalizedContentTranslations\Schemas\LocalizedContentTranslationInfolist;
use App\Filament\Resources\LocalizedContentTranslations\Tables\LocalizedContentTranslationsTable;
use App\Models\LocalizedContentTranslation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class LocalizedContentTranslationResource extends Resource
{
    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Content;

    protected static ?string $navigationLabel = 'Traductions du contenu';

    protected static ?string $modelLabel = 'traduction';

    protected static ?string $pluralModelLabel = 'traductions';

    protected static ?int $navigationSort = 43;

    protected static ?string $recordTitleAttribute = 'locale';

    protected static ?string $model = LocalizedContentTranslation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLanguage;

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
        return LocalizedContentTranslationForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return LocalizedContentTranslationInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LocalizedContentTranslationsTable::configure($table);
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
            'index' => ListLocalizedContentTranslations::route('/'),
            'view' => ViewLocalizedContentTranslation::route('/{record}'),
            'edit' => EditLocalizedContentTranslation::route('/{record}/edit'),
        ];
    }
}
