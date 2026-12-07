<?php

namespace App\Filament\Resources\UserAssessmentAttempts;

use App\Enums\NavigationGroup;
use App\Filament\Resources\UserAssessmentAttempts\Pages\CreateUserAssessmentAttempt;
use App\Filament\Resources\UserAssessmentAttempts\Pages\EditUserAssessmentAttempt;
use App\Filament\Resources\UserAssessmentAttempts\Pages\ListUserAssessmentAttempts;
use App\Filament\Resources\UserAssessmentAttempts\Schemas\UserAssessmentAttemptForm;
use App\Filament\Resources\UserAssessmentAttempts\Tables\UserAssessmentAttemptsTable;
use App\Models\UserAssessmentAttempt;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class UserAssessmentAttemptResource extends Resource
{
    protected static ?string $navigationLabel = 'Tentatives d’évaluation';

    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Users;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'tentative d’évaluation';

    protected static ?string $pluralModelLabel = 'tentatives d’évaluation';

    protected static ?string $model = UserAssessmentAttempt::class;

    public static function form(Schema $schema): Schema
    {
        return UserAssessmentAttemptForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UserAssessmentAttemptsTable::configure($table);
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
            'index' => ListUserAssessmentAttempts::route('/'),
            'create' => CreateUserAssessmentAttempt::route('/create'),
            'edit' => EditUserAssessmentAttempt::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return static::getModel()::count() > 10 ? 'success' : 'warning';
    }
}
