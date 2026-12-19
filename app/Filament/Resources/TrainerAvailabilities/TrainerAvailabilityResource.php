<?php

namespace App\Filament\Resources\TrainerAvailabilities;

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
    protected static ?string $model = TrainerAvailability::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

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
