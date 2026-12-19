<?php

namespace App\Filament\Resources\LearnerPortfolios;

use App\Filament\Resources\LearnerPortfolios\Pages\CreateLearnerPortfolio;
use App\Filament\Resources\LearnerPortfolios\Pages\EditLearnerPortfolio;
use App\Filament\Resources\LearnerPortfolios\Pages\ListLearnerPortfolios;
use App\Filament\Resources\LearnerPortfolios\Schemas\LearnerPortfolioForm;
use App\Filament\Resources\LearnerPortfolios\Tables\LearnerPortfoliosTable;
use App\Models\LearnerPortfolio;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class LearnerPortfolioResource extends Resource
{
    protected static ?string $model = LearnerPortfolio::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return LearnerPortfolioForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LearnerPortfoliosTable::configure($table);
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
            'index' => ListLearnerPortfolios::route('/'),
            'create' => CreateLearnerPortfolio::route('/create'),
            'edit' => EditLearnerPortfolio::route('/{record}/edit'),
        ];
    }
}
