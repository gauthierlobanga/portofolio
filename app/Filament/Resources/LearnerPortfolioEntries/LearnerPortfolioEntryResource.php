<?php

namespace App\Filament\Resources\LearnerPortfolioEntries;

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
    protected static ?string $model = LearnerPortfolioEntry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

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
