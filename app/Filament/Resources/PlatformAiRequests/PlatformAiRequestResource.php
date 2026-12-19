<?php

namespace App\Filament\Resources\PlatformAiRequests;

use App\Enums\NavigationGroup;
use App\Filament\Resources\PlatformAiRequests\Pages\CreatePlatformAiRequest;
use App\Filament\Resources\PlatformAiRequests\Pages\EditPlatformAiRequest;
use App\Filament\Resources\PlatformAiRequests\Pages\ListPlatformAiRequests;
use App\Filament\Resources\PlatformAiRequests\Schemas\PlatformAiRequestForm;
use App\Filament\Resources\PlatformAiRequests\Tables\PlatformAiRequestsTable;
use App\Models\PlatformAiRequest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PlatformAiRequestResource extends Resource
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

    protected static ?string $model = PlatformAiRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    public static function form(Schema $schema): Schema
    {
        return PlatformAiRequestForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PlatformAiRequestsTable::configure($table);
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
            'index' => ListPlatformAiRequests::route('/'),
            'create' => CreatePlatformAiRequest::route('/create'),
            'edit' => EditPlatformAiRequest::route('/{record}/edit'),
        ];
    }
}
