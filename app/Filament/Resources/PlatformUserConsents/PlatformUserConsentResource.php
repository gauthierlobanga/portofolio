<?php

namespace App\Filament\Resources\PlatformUserConsents;

use App\Filament\Resources\PlatformUserConsents\Pages\CreatePlatformUserConsent;
use App\Filament\Resources\PlatformUserConsents\Pages\EditPlatformUserConsent;
use App\Filament\Resources\PlatformUserConsents\Pages\ListPlatformUserConsents;
use App\Filament\Resources\PlatformUserConsents\Schemas\PlatformUserConsentForm;
use App\Filament\Resources\PlatformUserConsents\Tables\PlatformUserConsentsTable;
use App\Models\PlatformUserConsent;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PlatformUserConsentResource extends Resource
{
    protected static ?string $model = PlatformUserConsent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return PlatformUserConsentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PlatformUserConsentsTable::configure($table);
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
            'index' => ListPlatformUserConsents::route('/'),
            'create' => CreatePlatformUserConsent::route('/create'),
            'edit' => EditPlatformUserConsent::route('/{record}/edit'),
        ];
    }
}
