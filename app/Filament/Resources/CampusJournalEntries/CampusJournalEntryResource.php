<?php

namespace App\Filament\Resources\CampusJournalEntries;

use App\Enums\NavigationGroup;
use App\Filament\Resources\CampusJournalEntries\Pages\CreateCampusJournalEntry;
use App\Filament\Resources\CampusJournalEntries\Pages\EditCampusJournalEntry;
use App\Filament\Resources\CampusJournalEntries\Pages\ListCampusJournalEntries;
use App\Filament\Resources\CampusJournalEntries\Pages\ViewCampusJournalEntry;
use App\Filament\Resources\CampusJournalEntries\Schemas\CampusJournalEntryForm;
use App\Filament\Resources\CampusJournalEntries\Schemas\CampusJournalEntryInfolist;
use App\Filament\Resources\CampusJournalEntries\Tables\CampusJournalEntriesTable;
use App\Models\CampusJournalEntry;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CampusJournalEntryResource extends Resource
{
    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Communication;

    protected static ?string $navigationLabel = 'Journaux de suivi Campus';

    protected static ?string $modelLabel = 'entrée de suivi';

    protected static ?string $pluralModelLabel = 'entrées de suivi';

    protected static ?int $navigationSort = 31;

    protected static ?string $recordTitleAttribute = 'content';

    protected static ?string $model = CampusJournalEntry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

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
        return CampusJournalEntryForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CampusJournalEntryInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CampusJournalEntriesTable::configure($table);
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
            'index' => ListCampusJournalEntries::route('/'),
            'create' => CreateCampusJournalEntry::route('/create'),
            'view' => ViewCampusJournalEntry::route('/{record}'),
            'edit' => EditCampusJournalEntry::route('/{record}/edit'),
        ];
    }
}
