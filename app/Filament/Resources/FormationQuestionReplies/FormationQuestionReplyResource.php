<?php

namespace App\Filament\Resources\FormationQuestionReplies;

use App\Enums\NavigationGroup;
use App\Filament\Resources\FormationQuestionReplies\Pages\CreateFormationQuestionReply;
use App\Filament\Resources\FormationQuestionReplies\Pages\EditFormationQuestionReply;
use App\Filament\Resources\FormationQuestionReplies\Pages\ListFormationQuestionReplies;
use App\Filament\Resources\FormationQuestionReplies\Pages\ViewFormationQuestionReply;
use App\Filament\Resources\FormationQuestionReplies\Schemas\FormationQuestionReplyForm;
use App\Filament\Resources\FormationQuestionReplies\Schemas\FormationQuestionReplyInfolist;
use App\Filament\Resources\FormationQuestionReplies\Tables\FormationQuestionRepliesTable;
use App\Models\FormationQuestionReply;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class FormationQuestionReplyResource extends Resource
{
    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Communication;

    protected static ?string $navigationLabel = 'Réponses des formations';

    protected static ?string $modelLabel = 'réponse de formation';

    protected static ?string $pluralModelLabel = 'réponses de formation';

    protected static ?int $navigationSort = 36;

    protected static ?string $recordTitleAttribute = 'body';

    protected static ?string $model = FormationQuestionReply::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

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
        return FormationQuestionReplyForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return FormationQuestionReplyInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FormationQuestionRepliesTable::configure($table);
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
            'index' => ListFormationQuestionReplies::route('/'),
            'create' => CreateFormationQuestionReply::route('/create'),
            'view' => ViewFormationQuestionReply::route('/{record}'),
            'edit' => EditFormationQuestionReply::route('/{record}/edit'),
        ];
    }
}
