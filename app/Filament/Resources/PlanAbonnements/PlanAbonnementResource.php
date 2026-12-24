<?php

namespace App\Filament\Resources\PlanAbonnements;

use App\Enums\NavigationGroup;
use App\Filament\Resources\PlanAbonnements\Pages\CreatePlanAbonnement;
use App\Filament\Resources\PlanAbonnements\Pages\EditPlanAbonnement;
use App\Filament\Resources\PlanAbonnements\Pages\ListPlanAbonnements;
use App\Filament\Resources\PlanAbonnements\Schemas\PlanAbonnementForm;
use App\Filament\Resources\PlanAbonnements\Tables\PlanAbonnementsTable;
use App\Models\PlanAbonnement;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PlanAbonnementResource extends Resource
{
    protected static ?string $navigationLabel = 'Plans Premium';

    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Shop;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'plan Premium';

    protected static ?string $pluralModelLabel = 'plans Premium';

    protected static ?string $model = PlanAbonnement::class;

    protected static ?string $recordTitleAttribute = 'name';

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
        return PlanAbonnementForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PlanAbonnementsTable::configure($table);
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
            'index' => ListPlanAbonnements::route('/'),
            'create' => CreatePlanAbonnement::route('/create'),
            'edit' => EditPlanAbonnement::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
