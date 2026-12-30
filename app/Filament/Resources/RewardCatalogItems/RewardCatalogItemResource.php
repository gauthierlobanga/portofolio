<?php

namespace App\Filament\Resources\RewardCatalogItems;

use App\Enums\NavigationGroup;
use App\Filament\Resources\RewardCatalogItems\Pages\CreateRewardCatalogItem;
use App\Filament\Resources\RewardCatalogItems\Pages\EditRewardCatalogItem;
use App\Filament\Resources\RewardCatalogItems\Pages\ListRewardCatalogItems;
use App\Filament\Resources\RewardCatalogItems\RelationManagers\RedemptionsRelationManager;
use App\Filament\Resources\RewardCatalogItems\Schemas\RewardCatalogItemForm;
use App\Filament\Resources\RewardCatalogItems\Tables\RewardCatalogItemsTable;
use App\Models\RewardCatalogItem;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class RewardCatalogItemResource extends Resource
{
    protected static ?string $navigationLabel = 'Catalogue des récompenses';

    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Shop;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'récompense';

    protected static ?string $pluralModelLabel = 'récompenses';

    protected static ?string $model = RewardCatalogItem::class;

    protected static ?string $recordTitleAttribute = 'title';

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
        return RewardCatalogItemForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RewardCatalogItemsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            RedemptionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRewardCatalogItems::route('/'),
            'create' => CreateRewardCatalogItem::route('/create'),
            'edit' => EditRewardCatalogItem::route('/{record}/edit'),
        ];
    }
}
