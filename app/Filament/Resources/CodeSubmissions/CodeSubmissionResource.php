<?php

namespace App\Filament\Resources\CodeSubmissions;

use App\Enums\NavigationGroup;
use App\Filament\Resources\CodeSubmissions\Pages\ListCodeSubmissions;
use App\Filament\Resources\CodeSubmissions\Pages\ViewCodeSubmission;
use App\Filament\Resources\CodeSubmissions\Schemas\CodeSubmissionForm;
use App\Filament\Resources\CodeSubmissions\Schemas\CodeSubmissionInfolist;
use App\Filament\Resources\CodeSubmissions\Tables\CodeSubmissionsTable;
use App\Models\CodeSubmission;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CodeSubmissionResource extends Resource
{
    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Security;

    protected static ?string $navigationLabel = 'Soumissions de code';

    protected static ?string $modelLabel = 'soumission de code';

    protected static ?string $pluralModelLabel = 'soumissions de code';

    protected static ?int $navigationSort = 40;

    protected static ?string $recordTitleAttribute = 'language';

    protected static ?string $model = CodeSubmission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCodeBracket;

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
        return CodeSubmissionForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CodeSubmissionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CodeSubmissionsTable::configure($table);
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
            'index' => ListCodeSubmissions::route('/'),
            'view' => ViewCodeSubmission::route('/{record}'),
        ];
    }
}
