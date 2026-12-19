<?php

namespace App\Filament\Resources\CompetitionSeasons;

use App\Enums\NavigationGroup;
use App\Filament\Resources\CompetitionSeasons\Pages\CreateCompetitionSeason;
use App\Filament\Resources\CompetitionSeasons\Pages\EditCompetitionSeason;
use App\Filament\Resources\CompetitionSeasons\Pages\ListCompetitionSeasons;
use App\Filament\Resources\CompetitionSeasons\Pages\ViewCompetitionSeason;
use App\Filament\Resources\CompetitionSeasons\Schemas\CompetitionSeasonForm;
use App\Filament\Resources\CompetitionSeasons\Schemas\CompetitionSeasonInfolist;
use App\Filament\Resources\CompetitionSeasons\Tables\CompetitionSeasonsTable;
use App\Models\CompetitionSeason;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CompetitionSeasonResource extends Resource
{
    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Announcements;

    protected static ?string $navigationLabel = 'Saisons de concours';

    protected static ?string $modelLabel = 'saison de concours';

    protected static ?string $pluralModelLabel = 'saisons de concours';

    protected static ?int $navigationSort = 33;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $model = CompetitionSeason::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;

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
        return CompetitionSeasonForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CompetitionSeasonInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CompetitionSeasonsTable::configure($table);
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
            'index' => ListCompetitionSeasons::route('/'),
            'create' => CreateCompetitionSeason::route('/create'),
            'view' => ViewCompetitionSeason::route('/{record}'),
            'edit' => EditCompetitionSeason::route('/{record}/edit'),
        ];
    }
}
