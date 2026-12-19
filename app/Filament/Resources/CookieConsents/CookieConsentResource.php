<?php

namespace App\Filament\Resources\CookieConsents;

use App\Enums\NavigationGroup;
use App\Filament\Resources\CookieConsents\Pages\ListCookieConsents;
use App\Filament\Resources\CookieConsents\Pages\ViewCookieConsent;
use App\Filament\Resources\CookieConsents\Schemas\CookieConsentForm;
use App\Filament\Resources\CookieConsents\Schemas\CookieConsentInfolist;
use App\Filament\Resources\CookieConsents\Tables\CookieConsentsTable;
use App\Models\CookieConsent;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CookieConsentResource extends Resource
{
    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Security;

    protected static ?string $navigationLabel = 'Consentements cookies';

    protected static ?string $modelLabel = 'consentement cookies';

    protected static ?string $pluralModelLabel = 'consentements cookies';

    protected static ?int $navigationSort = 41;

    protected static ?string $recordTitleAttribute = 'id';

    protected static ?string $model = CookieConsent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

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
        return CookieConsentForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CookieConsentInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CookieConsentsTable::configure($table);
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
            'index' => ListCookieConsents::route('/'),
            'view' => ViewCookieConsent::route('/{record}'),
        ];
    }
}
