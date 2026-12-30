<?php

namespace App\Filament\Resources\CampusAcademicSessions;

use App\Enums\NavigationGroup;
use App\Filament\Resources\CampusAcademicSessions\Pages\CreateCampusAcademicSession;
use App\Filament\Resources\CampusAcademicSessions\Pages\EditCampusAcademicSession;
use App\Filament\Resources\CampusAcademicSessions\Pages\ListCampusAcademicSessions;
use App\Filament\Resources\CampusAcademicSessions\RelationManagers\AttendanceRelationManager;
use App\Filament\Resources\CampusAcademicSessions\Schemas\CampusAcademicSessionForm;
use App\Filament\Resources\CampusAcademicSessions\Tables\CampusAcademicSessionsTable;
use App\Models\CampusAcademicSession;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CampusAcademicSessionResource extends Resource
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

    protected static ?string $model = CampusAcademicSession::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    public static function form(Schema $schema): Schema
    {
        return CampusAcademicSessionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CampusAcademicSessionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            AttendanceRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCampusAcademicSessions::route('/'),
            'create' => CreateCampusAcademicSession::route('/create'),
            'edit' => EditCampusAcademicSession::route('/{record}/edit'),
        ];
    }
}
