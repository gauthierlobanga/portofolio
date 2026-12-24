<?php

namespace App\Filament\Resources\CommentLikes;

use App\Enums\NavigationGroup;
use App\Filament\Resources\CommentLikes\Pages\CreateCommentLike;
use App\Filament\Resources\CommentLikes\Pages\EditCommentLike;
use App\Filament\Resources\CommentLikes\Pages\ListCommentLikes;
use App\Filament\Resources\CommentLikes\Schemas\CommentLikeForm;
use App\Filament\Resources\CommentLikes\Tables\CommentLikesTable;
use App\Models\CommentLike;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CommentLikeResource extends Resource
{
    protected static ?string $navigationLabel = 'Mentions J’aime';

    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Share;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'mention J’aime';

    protected static ?string $pluralModelLabel = 'mentions J’aime';

    protected static ?string $model = CommentLike::class;

    protected static ?string $recordTitleAttribute = 'type';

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
        return CommentLikeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CommentLikesTable::configure($table);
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
            'index' => ListCommentLikes::route('/'),
            'create' => CreateCommentLike::route('/create'),
            'edit' => EditCommentLike::route('/{record}/edit'),
        ];
    }
}
