<?php

namespace App\Filament\Resources\PlatformAuditLogs;

use App\Enums\NavigationGroup;
use App\Filament\Resources\PlatformAuditLogs\Pages\CreatePlatformAuditLog;
use App\Filament\Resources\PlatformAuditLogs\Pages\EditPlatformAuditLog;
use App\Filament\Resources\PlatformAuditLogs\Pages\ListPlatformAuditLogs;
use App\Filament\Resources\PlatformAuditLogs\Schemas\PlatformAuditLogForm;
use App\Filament\Resources\PlatformAuditLogs\Tables\PlatformAuditLogsTable;
use App\Models\PlatformAuditLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PlatformAuditLogResource extends Resource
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

    protected static ?string $model = PlatformAuditLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    public static function form(Schema $schema): Schema
    {
        return PlatformAuditLogForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PlatformAuditLogsTable::configure($table);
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
            'index' => ListPlatformAuditLogs::route('/'),
            'create' => CreatePlatformAuditLog::route('/create'),
            'edit' => EditPlatformAuditLog::route('/{record}/edit'),
        ];
    }
}
