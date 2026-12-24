<?php

namespace App\Filament\Resources\TypeDocumentLegals;

use App\Enums\NavigationGroup;
use App\Filament\Resources\TypeDocumentLegals\Pages\CreateTypeDocumentLegal;
use App\Filament\Resources\TypeDocumentLegals\Pages\EditTypeDocumentLegal;
use App\Filament\Resources\TypeDocumentLegals\Pages\ListTypeDocumentLegals;
use App\Filament\Resources\TypeDocumentLegals\Pages\ViewTypeDocumentLegal;
use App\Filament\Resources\TypeDocumentLegals\Schemas\TypeDocumentLegalForm;
use App\Filament\Resources\TypeDocumentLegals\Schemas\TypeDocumentLegalInfolist;
use App\Filament\Resources\TypeDocumentLegals\Tables\TypeDocumentLegalsTable;
use App\Models\TypeDocumentLegal;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TypeDocumentLegalResource extends Resource
{
    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Content;

    protected static ?string $navigationLabel = 'Types de documents légaux';

    protected static ?string $modelLabel = 'type de document légal';

    protected static ?string $pluralModelLabel = 'types de documents légaux';

    protected static ?int $navigationSort = 45;

    protected static ?string $recordTitleAttribute = 'nom';

    protected static ?string $model = TypeDocumentLegal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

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
        return TypeDocumentLegalForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return TypeDocumentLegalInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TypeDocumentLegalsTable::configure($table);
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
            'index' => ListTypeDocumentLegals::route('/'),
            'create' => CreateTypeDocumentLegal::route('/create'),
            'view' => ViewTypeDocumentLegal::route('/{record}'),
            'edit' => EditTypeDocumentLegal::route('/{record}/edit'),
        ];
    }
}
