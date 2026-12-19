<?php

namespace App\Filament\Resources\CampusAcademicSessions;

use App\Filament\Resources\CampusAcademicSessions\Pages\CreateCampusAcademicSession;
use App\Filament\Resources\CampusAcademicSessions\Pages\EditCampusAcademicSession;
use App\Filament\Resources\CampusAcademicSessions\Pages\ListCampusAcademicSessions;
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
    protected static ?string $model = CampusAcademicSession::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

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
            //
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
