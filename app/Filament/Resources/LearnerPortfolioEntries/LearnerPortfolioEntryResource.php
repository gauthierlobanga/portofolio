<?php

namespace App\Filament\Resources\LearnerPortfolioEntries;

use App\Enums\NavigationGroup;
use App\Filament\Resources\LearnerPortfolioEntries\Pages\CreateLearnerPortfolioEntry;
use App\Filament\Resources\LearnerPortfolioEntries\Pages\EditLearnerPortfolioEntry;
use App\Filament\Resources\LearnerPortfolioEntries\Pages\ListLearnerPortfolioEntries;
use App\Filament\Resources\LearnerPortfolioEntries\Schemas\LearnerPortfolioEntryForm;
use App\Filament\Resources\LearnerPortfolioEntries\Tables\LearnerPortfolioEntriesTable;
use App\Models\LearnerPortfolioEntry;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class LearnerPortfolioEntryResource extends Resource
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

    protected static ?string $model = LearnerPortfolioEntry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    public static function form(Schema $schema): Schema
    {
        return LearnerPortfolioEntryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LearnerPortfolioEntriesTable::configure($table);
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
            'index' => ListLearnerPortfolioEntries::route('/'),
            'create' => CreateLearnerPortfolioEntry::route('/create'),
            'edit' => EditLearnerPortfolioEntry::route('/{record}/edit'),
        ];
    }
}
