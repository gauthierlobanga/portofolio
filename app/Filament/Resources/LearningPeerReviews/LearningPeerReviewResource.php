<?php

namespace App\Filament\Resources\LearningPeerReviews;

use App\Enums\NavigationGroup;
use App\Filament\Resources\LearningPeerReviews\Pages\CreateLearningPeerReview;
use App\Filament\Resources\LearningPeerReviews\Pages\EditLearningPeerReview;
use App\Filament\Resources\LearningPeerReviews\Pages\ListLearningPeerReviews;
use App\Filament\Resources\LearningPeerReviews\Schemas\LearningPeerReviewForm;
use App\Filament\Resources\LearningPeerReviews\Tables\LearningPeerReviewsTable;
use App\Models\LearningPeerReview;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class LearningPeerReviewResource extends Resource
{
    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Campus;

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return static::getModel()::count() > 10 ? 'success' : 'warning';
    }

    protected static ?string $model = LearningPeerReview::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    public static function form(Schema $schema): Schema
    {
        return LearningPeerReviewForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LearningPeerReviewsTable::configure($table);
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
            'index' => ListLearningPeerReviews::route('/'),
            'create' => CreateLearningPeerReview::route('/create'),
            'edit' => EditLearningPeerReview::route('/{record}/edit'),
        ];
    }
}
