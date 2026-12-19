<?php

namespace App\Filament\Resources\LearningCredentials;

use App\Enums\NavigationGroup;
use App\Filament\Resources\LearningCredentials\Pages\CreateLearningCredential;
use App\Filament\Resources\LearningCredentials\Pages\EditLearningCredential;
use App\Filament\Resources\LearningCredentials\Pages\ListLearningCredentials;
use App\Filament\Resources\LearningCredentials\Schemas\LearningCredentialForm;
use App\Filament\Resources\LearningCredentials\Tables\LearningCredentialsTable;
use App\Models\LearningCredential;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class LearningCredentialResource extends Resource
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

    protected static ?string $model = LearningCredential::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    public static function form(Schema $schema): Schema
    {
        return LearningCredentialForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LearningCredentialsTable::configure($table);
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
            'index' => ListLearningCredentials::route('/'),
            'create' => CreateLearningCredential::route('/create'),
            'edit' => EditLearningCredential::route('/{record}/edit'),
        ];
    }
}
