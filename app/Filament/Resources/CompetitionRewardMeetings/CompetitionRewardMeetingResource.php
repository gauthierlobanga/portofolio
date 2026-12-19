<?php

namespace App\Filament\Resources\CompetitionRewardMeetings;

use App\Enums\NavigationGroup;
use App\Filament\Resources\CompetitionRewardMeetings\Pages\CreateCompetitionRewardMeeting;
use App\Filament\Resources\CompetitionRewardMeetings\Pages\EditCompetitionRewardMeeting;
use App\Filament\Resources\CompetitionRewardMeetings\Pages\ListCompetitionRewardMeetings;
use App\Filament\Resources\CompetitionRewardMeetings\Pages\ViewCompetitionRewardMeeting;
use App\Filament\Resources\CompetitionRewardMeetings\Schemas\CompetitionRewardMeetingForm;
use App\Filament\Resources\CompetitionRewardMeetings\Schemas\CompetitionRewardMeetingInfolist;
use App\Filament\Resources\CompetitionRewardMeetings\Tables\CompetitionRewardMeetingsTable;
use App\Models\CompetitionRewardMeeting;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CompetitionRewardMeetingResource extends Resource
{
    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Announcements;

    protected static ?string $navigationLabel = 'Séances de récompense';

    protected static ?string $modelLabel = 'séance de récompense';

    protected static ?string $pluralModelLabel = 'séances de récompense';

    protected static ?int $navigationSort = 32;

    protected static ?string $recordTitleAttribute = 'starts_at';

    protected static ?string $model = CompetitionRewardMeeting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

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
        return CompetitionRewardMeetingForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CompetitionRewardMeetingInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CompetitionRewardMeetingsTable::configure($table);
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
            'index' => ListCompetitionRewardMeetings::route('/'),
            'create' => CreateCompetitionRewardMeeting::route('/create'),
            'view' => ViewCompetitionRewardMeeting::route('/{record}'),
            'edit' => EditCompetitionRewardMeeting::route('/{record}/edit'),
        ];
    }
}
