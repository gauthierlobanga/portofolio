<?php

namespace App\Filament\Resources\CampusMeetingMinutes;

use App\Enums\NavigationGroup;
use App\Filament\Resources\CampusMeetingMinutes\Pages\CreateCampusMeetingMinute;
use App\Filament\Resources\CampusMeetingMinutes\Pages\EditCampusMeetingMinute;
use App\Filament\Resources\CampusMeetingMinutes\Pages\ListCampusMeetingMinutes;
use App\Filament\Resources\CampusMeetingMinutes\Schemas\CampusMeetingMinuteForm;
use App\Filament\Resources\CampusMeetingMinutes\Tables\CampusMeetingMinutesTable;
use App\Models\CampusMeetingMinute;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CampusMeetingMinuteResource extends Resource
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

    protected static ?string $model = CampusMeetingMinute::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    public static function form(Schema $schema): Schema
    {
        return CampusMeetingMinuteForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CampusMeetingMinutesTable::configure($table);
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
            'index' => ListCampusMeetingMinutes::route('/'),
            'create' => CreateCampusMeetingMinute::route('/create'),
            'edit' => EditCampusMeetingMinute::route('/{record}/edit'),
        ];
    }
}
