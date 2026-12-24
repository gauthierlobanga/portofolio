<?php

namespace App\Filament\Resources\CampusAccessLogs;

use App\Enums\NavigationGroup;
use App\Filament\Resources\CampusAccessLogs\Pages\ListCampusAccessLogs;
use App\Filament\Resources\CampusAccessLogs\Pages\ViewCampusAccessLog;
use App\Filament\Resources\CampusAccessLogs\Schemas\CampusAccessLogForm;
use App\Filament\Resources\CampusAccessLogs\Schemas\CampusAccessLogInfolist;
use App\Filament\Resources\CampusAccessLogs\Tables\CampusAccessLogsTable;
use App\Models\CampusAccessLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CampusAccessLogResource extends Resource
{
    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Security;

    protected static ?string $navigationLabel = 'Journaux Campus';

    protected static ?string $modelLabel = 'journal Campus';

    protected static ?string $pluralModelLabel = 'journaux Campus';

    protected static ?int $navigationSort = 30;

    protected static ?string $recordTitleAttribute = 'action';

    protected static ?string $model = CampusAccessLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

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
        return CampusAccessLogForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CampusAccessLogInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CampusAccessLogsTable::configure($table);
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
            'index' => ListCampusAccessLogs::route('/'),
            'view' => ViewCampusAccessLog::route('/{record}'),
        ];
    }
}
