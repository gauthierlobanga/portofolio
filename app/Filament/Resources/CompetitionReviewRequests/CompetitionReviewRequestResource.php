<?php

namespace App\Filament\Resources\CompetitionReviewRequests;

use App\Enums\NavigationGroup;
use App\Filament\Resources\CompetitionReviewRequests\Pages\CreateCompetitionReviewRequest;
use App\Filament\Resources\CompetitionReviewRequests\Pages\EditCompetitionReviewRequest;
use App\Filament\Resources\CompetitionReviewRequests\Pages\ListCompetitionReviewRequests;
use App\Filament\Resources\CompetitionReviewRequests\Pages\ViewCompetitionReviewRequest;
use App\Filament\Resources\CompetitionReviewRequests\Schemas\CompetitionReviewRequestForm;
use App\Filament\Resources\CompetitionReviewRequests\Schemas\CompetitionReviewRequestInfolist;
use App\Filament\Resources\CompetitionReviewRequests\Tables\CompetitionReviewRequestsTable;
use App\Models\CompetitionReviewRequest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CompetitionReviewRequestResource extends Resource
{
    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Announcements;

    protected static ?string $navigationLabel = 'Demandes de révision';

    protected static ?string $modelLabel = 'demande de révision';

    protected static ?string $pluralModelLabel = 'demandes de révision';

    protected static ?int $navigationSort = 30;

    protected static ?string $recordTitleAttribute = 'request_type';

    protected static ?string $model = CompetitionReviewRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPath;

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
        return CompetitionReviewRequestForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CompetitionReviewRequestInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CompetitionReviewRequestsTable::configure($table);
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
            'index' => ListCompetitionReviewRequests::route('/'),
            'create' => CreateCompetitionReviewRequest::route('/create'),
            'view' => ViewCompetitionReviewRequest::route('/{record}'),
            'edit' => EditCompetitionReviewRequest::route('/{record}/edit'),
        ];
    }
}
