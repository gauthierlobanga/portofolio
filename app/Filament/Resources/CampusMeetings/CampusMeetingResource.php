<?php

namespace App\Filament\Resources\CampusMeetings;

use App\Enums\NavigationGroup;
use App\Filament\Resources\CampusMeetings\Pages\CreateCampusMeeting;
use App\Filament\Resources\CampusMeetings\Pages\EditCampusMeeting;
use App\Filament\Resources\CampusMeetings\Pages\ListCampusMeetings;
use App\Filament\Resources\CampusMeetings\Pages\ViewCampusMeeting;
use App\Filament\Resources\CampusMeetings\Schemas\CampusMeetingForm;
use App\Filament\Resources\CampusMeetings\Schemas\CampusMeetingInfolist;
use App\Filament\Resources\CampusMeetings\Tables\CampusMeetingsTable;
use App\Models\CampusMeeting;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CampusMeetingResource extends Resource
{
    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Communication;

    protected static ?string $navigationLabel = 'Rendez-vous Campus';

    protected static ?string $modelLabel = 'rendez-vous Campus';

    protected static ?string $pluralModelLabel = 'rendez-vous Campus';

    protected static ?int $navigationSort = 32;

    protected static ?string $recordTitleAttribute = 'topic';

    protected static ?string $model = CampusMeeting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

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
        return CampusMeetingForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CampusMeetingInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CampusMeetingsTable::configure($table);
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
            'index' => ListCampusMeetings::route('/'),
            'create' => CreateCampusMeeting::route('/create'),
            'view' => ViewCampusMeeting::route('/{record}'),
            'edit' => EditCampusMeeting::route('/{record}/edit'),
        ];
    }
}
