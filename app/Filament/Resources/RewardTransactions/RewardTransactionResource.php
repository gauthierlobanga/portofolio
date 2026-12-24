<?php

namespace App\Filament\Resources\RewardTransactions;

use App\Enums\NavigationGroup;
use App\Filament\Resources\RewardTransactions\Pages\ListRewardTransactions;
use App\Filament\Resources\RewardTransactions\Pages\ViewRewardTransaction;
use App\Filament\Resources\RewardTransactions\Schemas\RewardTransactionForm;
use App\Filament\Resources\RewardTransactions\Schemas\RewardTransactionInfolist;
use App\Filament\Resources\RewardTransactions\Tables\RewardTransactionsTable;
use App\Models\RewardTransaction;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class RewardTransactionResource extends Resource
{
    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Security;

    protected static ?string $navigationLabel = 'Historique des points';

    protected static ?string $modelLabel = 'transaction de points';

    protected static ?string $pluralModelLabel = 'transactions de points';

    protected static ?int $navigationSort = 42;

    protected static ?string $recordTitleAttribute = 'action_type';

    protected static ?string $model = RewardTransaction::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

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
        return RewardTransactionForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return RewardTransactionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RewardTransactionsTable::configure($table);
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
            'index' => ListRewardTransactions::route('/'),
            'view' => ViewRewardTransaction::route('/{record}'),
        ];
    }
}
