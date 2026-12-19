<?php

namespace App\Filament\Resources\UserProjectSubmissionReviews;

use App\Enums\NavigationGroup;
use App\Filament\Resources\UserProjectSubmissionReviews\Pages\CreateUserProjectSubmissionReview;
use App\Filament\Resources\UserProjectSubmissionReviews\Pages\EditUserProjectSubmissionReview;
use App\Filament\Resources\UserProjectSubmissionReviews\Pages\ListUserProjectSubmissionReviews;
use App\Filament\Resources\UserProjectSubmissionReviews\Pages\ViewUserProjectSubmissionReview;
use App\Filament\Resources\UserProjectSubmissionReviews\Schemas\UserProjectSubmissionReviewForm;
use App\Filament\Resources\UserProjectSubmissionReviews\Schemas\UserProjectSubmissionReviewInfolist;
use App\Filament\Resources\UserProjectSubmissionReviews\Tables\UserProjectSubmissionReviewsTable;
use App\Models\UserProjectSubmissionReview;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class UserProjectSubmissionReviewResource extends Resource
{
    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Content;

    protected static ?string $navigationLabel = 'Corrections des projets';

    protected static ?string $modelLabel = 'correction de projet';

    protected static ?string $pluralModelLabel = 'corrections de projets';

    protected static ?int $navigationSort = 46;

    protected static ?string $recordTitleAttribute = 'status';

    protected static ?string $model = UserProjectSubmissionReview::class;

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
        return UserProjectSubmissionReviewForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return UserProjectSubmissionReviewInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UserProjectSubmissionReviewsTable::configure($table);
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
            'index' => ListUserProjectSubmissionReviews::route('/'),
            'create' => CreateUserProjectSubmissionReview::route('/create'),
            'view' => ViewUserProjectSubmissionReview::route('/{record}'),
            'edit' => EditUserProjectSubmissionReview::route('/{record}/edit'),
        ];
    }
}
