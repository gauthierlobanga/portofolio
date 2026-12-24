<?php

namespace App\Filament\Resources\CompetitionRewardClaims;

use App\Enums\NavigationGroup;
use App\Filament\Resources\CompetitionRewardClaims\Pages\CreateCompetitionRewardClaim;
use App\Filament\Resources\CompetitionRewardClaims\Pages\EditCompetitionRewardClaim;
use App\Filament\Resources\CompetitionRewardClaims\Pages\ListCompetitionRewardClaims;
use App\Filament\Resources\CompetitionRewardClaims\Pages\ViewCompetitionRewardClaim;
use App\Filament\Resources\CompetitionRewardClaims\Schemas\CompetitionRewardClaimForm;
use App\Filament\Resources\CompetitionRewardClaims\Schemas\CompetitionRewardClaimInfolist;
use App\Filament\Resources\CompetitionRewardClaims\Tables\CompetitionRewardClaimsTable;
use App\Models\CompetitionRewardClaim;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CompetitionRewardClaimResource extends Resource
{
    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Announcements;

    protected static ?string $navigationLabel = 'Demandes de récompense';

    protected static ?string $modelLabel = 'demande de récompense';

    protected static ?string $pluralModelLabel = 'demandes de récompense';

    protected static ?int $navigationSort = 31;

    protected static ?string $recordTitleAttribute = 'status';

    protected static ?string $model = CompetitionRewardClaim::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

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
        return CompetitionRewardClaimForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CompetitionRewardClaimInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CompetitionRewardClaimsTable::configure($table);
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
            'index' => ListCompetitionRewardClaims::route('/'),
            'create' => CreateCompetitionRewardClaim::route('/create'),
            'view' => ViewCompetitionRewardClaim::route('/{record}'),
            'edit' => EditCompetitionRewardClaim::route('/{record}/edit'),
        ];
    }
}
