<?php

namespace App\Filament\Resources\CommentReports;

use App\Enums\NavigationGroup;
use App\Filament\Resources\CommentReports\Pages\CreateCommentReport;
use App\Filament\Resources\CommentReports\Pages\EditCommentReport;
use App\Filament\Resources\CommentReports\Pages\ListCommentReports;
use App\Filament\Resources\CommentReports\Schemas\CommentReportForm;
use App\Filament\Resources\CommentReports\Tables\CommentReportsTable;
use App\Models\CommentReport;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CommentReportResource extends Resource
{
    protected static ?string $navigationLabel = 'Signalements';

    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Share;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldExclamation;

    protected static ?int $navigationSort = 6;

    protected static ?string $modelLabel = 'signalement';

    protected static ?string $pluralModelLabel = 'signalements';

    protected static ?string $model = CommentReport::class;

    protected static ?string $recordTitleAttribute = 'status';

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
        return CommentReportForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CommentReportsTable::configure($table);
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
            'index' => ListCommentReports::route('/'),
            'create' => CreateCommentReport::route('/create'),
            'edit' => EditCommentReport::route('/{record}/edit'),
        ];
    }
}
