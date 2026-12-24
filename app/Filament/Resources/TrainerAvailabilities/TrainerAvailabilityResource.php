<?php

namespace App\Filament\Resources\TrainerAvailabilities;

use App\Enums\NavigationGroup;
use App\Filament\Resources\TrainerAvailabilities\Pages\CreateTrainerAvailability;
use App\Filament\Resources\TrainerAvailabilities\Pages\EditTrainerAvailability;
use App\Filament\Resources\TrainerAvailabilities\Pages\ListTrainerAvailabilities;
use App\Filament\Resources\TrainerAvailabilities\Schemas\TrainerAvailabilityForm;
use App\Filament\Resources\TrainerAvailabilities\Tables\TrainerAvailabilitiesTable;
use App\Models\TrainerAvailability;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TrainerAvailabilityResource extends Resource
{
    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Campus;

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return static::getModel()::count() > 10 ? 'success' : 'warning';
    }

    protected static ?string $model = TrainerAvailability::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    public static function form(Schema $schema): Schema
    {
        return TrainerAvailabilityForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TrainerAvailabilitiesTable::configure($table);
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
            'index' => ListTrainerAvailabilities::route('/'),
            'create' => CreateTrainerAvailability::route('/create'),
            'edit' => EditTrainerAvailability::route('/{record}/edit'),
        ];
    }
}
