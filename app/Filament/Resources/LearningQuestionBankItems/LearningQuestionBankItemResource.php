<?php

namespace App\Filament\Resources\LearningQuestionBankItems;

use App\Enums\NavigationGroup;
use App\Filament\Resources\LearningQuestionBankItems\Pages\CreateLearningQuestionBankItem;
use App\Filament\Resources\LearningQuestionBankItems\Pages\EditLearningQuestionBankItem;
use App\Filament\Resources\LearningQuestionBankItems\Pages\ListLearningQuestionBankItems;
use App\Filament\Resources\LearningQuestionBankItems\Schemas\LearningQuestionBankItemForm;
use App\Filament\Resources\LearningQuestionBankItems\Tables\LearningQuestionBankItemsTable;
use App\Models\LearningQuestionBankItem;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class LearningQuestionBankItemResource extends Resource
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

    protected static ?string $model = LearningQuestionBankItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    public static function form(Schema $schema): Schema
    {
        return LearningQuestionBankItemForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LearningQuestionBankItemsTable::configure($table);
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
            'index' => ListLearningQuestionBankItems::route('/'),
            'create' => CreateLearningQuestionBankItem::route('/create'),
            'edit' => EditLearningQuestionBankItem::route('/{record}/edit'),
        ];
    }
}
