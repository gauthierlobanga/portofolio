<?php

namespace App\Filament\Resources\RewardCatalogItems;

use App\Enums\NavigationGroup;
use App\Filament\Resources\RewardCatalogItems\Pages\CreateRewardCatalogItem;
use App\Filament\Resources\RewardCatalogItems\Pages\EditRewardCatalogItem;
use App\Filament\Resources\RewardCatalogItems\Pages\ListRewardCatalogItems;
use App\Filament\Resources\RewardCatalogItems\Schemas\RewardCatalogItemForm;
use App\Filament\Resources\RewardCatalogItems\Tables\RewardCatalogItemsTable;
use App\Models\RewardCatalogItem;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class RewardCatalogItemResource extends Resource
{
    protected static ?string $model = RewardCatalogItem::class;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Shop;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static ?string $modelLabel = 'Récompense';

    protected static ?string $pluralModelLabel = 'Catalogue Récompenses';

    protected static ?string $recordTitleAttribute = 'title';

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
            //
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
