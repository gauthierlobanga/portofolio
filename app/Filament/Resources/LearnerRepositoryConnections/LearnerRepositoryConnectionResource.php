<?php

namespace App\Filament\Resources\LearnerRepositoryConnections;

use App\Enums\NavigationGroup;
use App\Filament\Resources\LearnerRepositoryConnections\Pages\CreateLearnerRepositoryConnection;
use App\Filament\Resources\LearnerRepositoryConnections\Pages\EditLearnerRepositoryConnection;
use App\Filament\Resources\LearnerRepositoryConnections\Pages\ListLearnerRepositoryConnections;
use App\Filament\Resources\LearnerRepositoryConnections\Schemas\LearnerRepositoryConnectionForm;
use App\Filament\Resources\LearnerRepositoryConnections\Tables\LearnerRepositoryConnectionsTable;
use App\Models\LearnerRepositoryConnection;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class LearnerRepositoryConnectionResource extends Resource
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

    protected static ?string $model = LearnerRepositoryConnection::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCodeBracketSquare;

    public static function form(Schema $schema): Schema
    {
        return LearnerRepositoryConnectionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LearnerRepositoryConnectionsTable::configure($table);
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
            'index' => ListLearnerRepositoryConnections::route('/'),
            'create' => CreateLearnerRepositoryConnection::route('/create'),
            'edit' => EditLearnerRepositoryConnection::route('/{record}/edit'),
        ];
    }
}
