<?php

namespace App\Filament\Resources\FormationQuestions;

use App\Enums\NavigationGroup;
use App\Filament\Resources\FormationQuestions\Pages\CreateFormationQuestion;
use App\Filament\Resources\FormationQuestions\Pages\EditFormationQuestion;
use App\Filament\Resources\FormationQuestions\Pages\ListFormationQuestions;
use App\Filament\Resources\FormationQuestions\Pages\ViewFormationQuestion;
use App\Filament\Resources\FormationQuestions\Schemas\FormationQuestionForm;
use App\Filament\Resources\FormationQuestions\Schemas\FormationQuestionInfolist;
use App\Filament\Resources\FormationQuestions\Tables\FormationQuestionsTable;
use App\Models\FormationQuestion;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class FormationQuestionResource extends Resource
{
    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Communication;

    protected static ?string $navigationLabel = 'Questions des formations';

    protected static ?string $modelLabel = 'question de formation';

    protected static ?string $pluralModelLabel = 'questions de formation';

    protected static ?int $navigationSort = 35;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $model = FormationQuestion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftEllipsis;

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
        return FormationQuestionForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return FormationQuestionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FormationQuestionsTable::configure($table);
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
            'index' => ListFormationQuestions::route('/'),
            'create' => CreateFormationQuestion::route('/create'),
            'view' => ViewFormationQuestion::route('/{record}'),
            'edit' => EditFormationQuestion::route('/{record}/edit'),
        ];
    }
}
