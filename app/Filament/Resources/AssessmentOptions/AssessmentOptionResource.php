<?php

namespace App\Filament\Resources\AssessmentOptions;

use App\Enums\NavigationGroup;
use App\Filament\Resources\AssessmentOptions\Pages\CreateAssessmentOption;
use App\Filament\Resources\AssessmentOptions\Pages\EditAssessmentOption;
use App\Filament\Resources\AssessmentOptions\Pages\ListAssessmentOptions;
use App\Filament\Resources\AssessmentOptions\Pages\ViewAssessmentOption;
use App\Filament\Resources\AssessmentOptions\Schemas\AssessmentOptionForm;
use App\Filament\Resources\AssessmentOptions\Schemas\AssessmentOptionInfolist;
use App\Filament\Resources\AssessmentOptions\Tables\AssessmentOptionsTable;
use App\Models\AssessmentOption;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class AssessmentOptionResource extends Resource
{
    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Content;

    protected static ?string $navigationLabel = 'Options de réponse';

    protected static ?string $modelLabel = 'option de réponse';

    protected static ?string $pluralModelLabel = 'options de réponse';

    protected static ?int $navigationSort = 41;

    protected static ?string $recordTitleAttribute = 'option_text';

    protected static ?string $model = AssessmentOption::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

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
        return AssessmentOptionForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return AssessmentOptionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AssessmentOptionsTable::configure($table);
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
            'index' => ListAssessmentOptions::route('/'),
            'create' => CreateAssessmentOption::route('/create'),
            'view' => ViewAssessmentOption::route('/{record}'),
            'edit' => EditAssessmentOption::route('/{record}/edit'),
        ];
    }
}
