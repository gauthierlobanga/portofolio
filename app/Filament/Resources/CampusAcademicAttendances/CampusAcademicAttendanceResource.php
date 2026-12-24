<?php

namespace App\Filament\Resources\CampusAcademicAttendances;

use App\Enums\NavigationGroup;
use App\Filament\Resources\CampusAcademicAttendances\Pages\CreateCampusAcademicAttendance;
use App\Filament\Resources\CampusAcademicAttendances\Pages\EditCampusAcademicAttendance;
use App\Filament\Resources\CampusAcademicAttendances\Pages\ListCampusAcademicAttendances;
use App\Filament\Resources\CampusAcademicAttendances\Schemas\CampusAcademicAttendanceForm;
use App\Filament\Resources\CampusAcademicAttendances\Tables\CampusAcademicAttendancesTable;
use App\Models\CampusAcademicAttendance;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CampusAcademicAttendanceResource extends Resource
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

    protected static ?string $model = CampusAcademicAttendance::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    public static function form(Schema $schema): Schema
    {
        return CampusAcademicAttendanceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CampusAcademicAttendancesTable::configure($table);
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
            'index' => ListCampusAcademicAttendances::route('/'),
            'create' => CreateCampusAcademicAttendance::route('/create'),
            'edit' => EditCampusAcademicAttendance::route('/{record}/edit'),
        ];
    }
}
