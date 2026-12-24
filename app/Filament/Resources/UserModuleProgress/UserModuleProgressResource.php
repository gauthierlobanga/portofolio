<?php

namespace App\Filament\Resources\UserModuleProgress;

use App\Enums\NavigationGroup;
use App\Filament\Resources\UserModuleProgress\Pages\CreateUserModuleProgress;
use App\Filament\Resources\UserModuleProgress\Pages\EditUserModuleProgress;
use App\Filament\Resources\UserModuleProgress\Pages\ListUserModuleProgress;
use App\Filament\Resources\UserModuleProgress\Schemas\UserModuleProgressForm;
use App\Filament\Resources\UserModuleProgress\Tables\UserModuleProgressTable;
use App\Models\UserModuleProgress;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class UserModuleProgressResource extends Resource
{
    protected static ?string $navigationLabel = 'Progression des modules';

    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Users;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'progression de module';

    protected static ?string $pluralModelLabel = 'progressions de modules';

    protected static ?string $model = UserModuleProgress::class;

    protected static ?string $recordTitleAttribute = 'id';

    public static function form(Schema $schema): Schema
    {
        return UserModuleProgressForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UserModuleProgressTable::configure($table);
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
            'index' => ListUserModuleProgress::route('/'),
            'create' => CreateUserModuleProgress::route('/create'),
            'edit' => EditUserModuleProgress::route('/{record}/edit'),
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
