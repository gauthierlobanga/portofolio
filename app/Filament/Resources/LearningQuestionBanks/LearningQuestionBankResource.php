<?php

namespace App\Filament\Resources\LearningQuestionBanks;

use App\Enums\NavigationGroup;
use App\Filament\Resources\LearningQuestionBanks\Pages\CreateLearningQuestionBank;
use App\Filament\Resources\LearningQuestionBanks\Pages\EditLearningQuestionBank;
use App\Filament\Resources\LearningQuestionBanks\Pages\ListLearningQuestionBanks;
use App\Filament\Resources\LearningQuestionBanks\Schemas\LearningQuestionBankForm;
use App\Filament\Resources\LearningQuestionBanks\Tables\LearningQuestionBanksTable;
use App\Models\LearningQuestionBank;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class LearningQuestionBankResource extends Resource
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

    protected static ?string $model = LearningQuestionBank::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    public static function form(Schema $schema): Schema
    {
        return LearningQuestionBankForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LearningQuestionBanksTable::configure($table);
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
            'index' => ListLearningQuestionBanks::route('/'),
            'create' => CreateLearningQuestionBank::route('/create'),
            'edit' => EditLearningQuestionBank::route('/{record}/edit'),
        ];
    }
}
