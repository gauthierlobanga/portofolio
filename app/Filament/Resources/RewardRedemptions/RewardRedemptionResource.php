<?php

namespace App\Filament\Resources\RewardRedemptions;

use App\Enums\NavigationGroup;
use App\Filament\Resources\RewardRedemptions\Pages\CreateRewardRedemption;
use App\Filament\Resources\RewardRedemptions\Pages\EditRewardRedemption;
use App\Filament\Resources\RewardRedemptions\Pages\ListRewardRedemptions;
use App\Filament\Resources\RewardRedemptions\Pages\ViewRewardRedemption;
use App\Filament\Resources\RewardRedemptions\Schemas\RewardRedemptionForm;
use App\Filament\Resources\RewardRedemptions\Schemas\RewardRedemptionInfolist;
use App\Filament\Resources\RewardRedemptions\Tables\RewardRedemptionsTable;
use App\Models\RewardRedemption;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class RewardRedemptionResource extends Resource
{
    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Shop;

    protected static ?string $navigationLabel = 'Récompenses réclamées';

    protected static ?string $modelLabel = 'échange de récompense';

    protected static ?string $pluralModelLabel = 'échanges de récompenses';

    protected static ?int $navigationSort = 30;

    protected static ?string $recordTitleAttribute = 'status';

    protected static ?string $model = RewardRedemption::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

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
        return RewardRedemptionForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return RewardRedemptionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RewardRedemptionsTable::configure($table);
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
            'index' => ListRewardRedemptions::route('/'),
            'create' => CreateRewardRedemption::route('/create'),
            'view' => ViewRewardRedemption::route('/{record}'),
            'edit' => EditRewardRedemption::route('/{record}/edit'),
        ];
    }
}
