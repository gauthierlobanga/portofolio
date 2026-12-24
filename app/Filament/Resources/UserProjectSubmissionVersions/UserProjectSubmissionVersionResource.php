<?php

namespace App\Filament\Resources\UserProjectSubmissionVersions;

use App\Enums\NavigationGroup;
use App\Filament\Resources\UserProjectSubmissionVersions\Pages\ListUserProjectSubmissionVersions;
use App\Filament\Resources\UserProjectSubmissionVersions\Pages\ViewUserProjectSubmissionVersion;
use App\Filament\Resources\UserProjectSubmissionVersions\Schemas\UserProjectSubmissionVersionForm;
use App\Filament\Resources\UserProjectSubmissionVersions\Schemas\UserProjectSubmissionVersionInfolist;
use App\Filament\Resources\UserProjectSubmissionVersions\Tables\UserProjectSubmissionVersionsTable;
use App\Models\UserProjectSubmissionVersion;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class UserProjectSubmissionVersionResource extends Resource
{
    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Security;

    protected static ?string $navigationLabel = 'Versions des projets remis';

    protected static ?string $modelLabel = 'version de projet remis';

    protected static ?string $pluralModelLabel = 'versions de projets remis';

    protected static ?int $navigationSort = 44;

    protected static ?string $recordTitleAttribute = 'attempt_number';

    protected static ?string $model = UserProjectSubmissionVersion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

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
        return UserProjectSubmissionVersionForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return UserProjectSubmissionVersionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UserProjectSubmissionVersionsTable::configure($table);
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
            'index' => ListUserProjectSubmissionVersions::route('/'),
            'view' => ViewUserProjectSubmissionVersion::route('/{record}'),
        ];
    }
}
