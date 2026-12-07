<?php

namespace App\Filament\Resources\FormationModulePurchases;

use App\Enums\NavigationGroup;
use App\Filament\Resources\FormationModulePurchases\Pages\EditFormationModulePurchase;
use App\Filament\Resources\FormationModulePurchases\Pages\ListFormationModulePurchases;
use App\Filament\Resources\FormationModulePurchases\Schemas\FormationModulePurchaseForm;
use App\Filament\Resources\FormationModulePurchases\Tables\FormationModulePurchasesTable;
use App\Models\FormationModulePurchase;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class FormationModulePurchaseResource extends Resource
{
    protected static ?string $navigationLabel = 'Achats de modules';

    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Content;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'achat de module';

    protected static ?string $pluralModelLabel = 'achats de modules';

    protected static ?string $model = FormationModulePurchase::class;

    protected static ?string $recordTitleAttribute = 'payment_reference';

    public static function form(Schema $schema): Schema
    {
        return FormationModulePurchaseForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FormationModulePurchasesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFormationModulePurchases::route('/'),
            'edit' => EditFormationModulePurchase::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $pendingCount = static::getModel()::query()
            ->where('status', FormationModulePurchase::STATUS_PENDING)
            ->count();

        return $pendingCount > 0 ? (string) $pendingCount : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return static::hasPendingPurchases() ? 'warning' : 'success';
    }

    private static function hasPendingPurchases(): bool
    {
        return static::getModel()::query()
            ->where('status', FormationModulePurchase::STATUS_PENDING)
            ->exists();
    }
}
