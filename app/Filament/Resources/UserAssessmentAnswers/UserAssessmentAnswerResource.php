<?php

namespace App\Filament\Resources\UserAssessmentAnswers;

use App\Enums\NavigationGroup;
use App\Filament\Resources\UserAssessmentAnswers\Pages\ListUserAssessmentAnswers;
use App\Filament\Resources\UserAssessmentAnswers\Pages\ViewUserAssessmentAnswer;
use App\Filament\Resources\UserAssessmentAnswers\Schemas\UserAssessmentAnswerForm;
use App\Filament\Resources\UserAssessmentAnswers\Schemas\UserAssessmentAnswerInfolist;
use App\Filament\Resources\UserAssessmentAnswers\Tables\UserAssessmentAnswersTable;
use App\Models\UserAssessmentAnswer;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class UserAssessmentAnswerResource extends Resource
{
    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Security;

    protected static ?string $navigationLabel = 'Réponses aux évaluations';

    protected static ?string $modelLabel = 'réponse évaluation';

    protected static ?string $pluralModelLabel = 'réponses évaluation';

    protected static ?int $navigationSort = 43;

    protected static ?string $recordTitleAttribute = 'id';

    protected static ?string $model = UserAssessmentAnswer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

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
        return UserAssessmentAnswerForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return UserAssessmentAnswerInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UserAssessmentAnswersTable::configure($table);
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
            'index' => ListUserAssessmentAnswers::route('/'),
            'view' => ViewUserAssessmentAnswer::route('/{record}'),
        ];
    }
}
