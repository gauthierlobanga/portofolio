<?php

namespace App\Filament\Resources\PostRevisions;

use App\Enums\NavigationGroup;
use App\Filament\Resources\PostRevisions\Pages\ListPostRevisions;
use App\Filament\Resources\PostRevisions\Pages\ViewPostRevision;
use App\Filament\Resources\PostRevisions\Schemas\PostRevisionForm;
use App\Filament\Resources\PostRevisions\Schemas\PostRevisionInfolist;
use App\Filament\Resources\PostRevisions\Tables\PostRevisionsTable;
use App\Models\PostRevision;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PostRevisionResource extends Resource
{
    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Blog;

    protected static ?string $navigationLabel = 'Historique des articles';

    protected static ?string $modelLabel = 'révision article';

    protected static ?string $pluralModelLabel = 'révisions articles';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $model = PostRevision::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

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
        return PostRevisionForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PostRevisionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PostRevisionsTable::configure($table);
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
            'index' => ListPostRevisions::route('/'),
            'view' => ViewPostRevision::route('/{record}'),
        ];
    }
}
