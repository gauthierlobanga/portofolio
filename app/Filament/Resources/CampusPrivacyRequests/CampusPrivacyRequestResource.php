<?php

namespace App\Filament\Resources\CampusPrivacyRequests;

use App\Enums\NavigationGroup;
use App\Filament\Resources\CampusPrivacyRequests\Pages\CreateCampusPrivacyRequest;
use App\Filament\Resources\CampusPrivacyRequests\Pages\EditCampusPrivacyRequest;
use App\Filament\Resources\CampusPrivacyRequests\Pages\ListCampusPrivacyRequests;
use App\Filament\Resources\CampusPrivacyRequests\Pages\ViewCampusPrivacyRequest;
use App\Filament\Resources\CampusPrivacyRequests\Schemas\CampusPrivacyRequestForm;
use App\Filament\Resources\CampusPrivacyRequests\Schemas\CampusPrivacyRequestInfolist;
use App\Filament\Resources\CampusPrivacyRequests\Tables\CampusPrivacyRequestsTable;
use App\Models\CampusPrivacyRequest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CampusPrivacyRequestResource extends Resource
{
    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Security;

    protected static ?string $navigationLabel = 'Demandes de confidentialité';

    protected static ?string $modelLabel = 'demande de confidentialité';

    protected static ?string $pluralModelLabel = 'demandes de confidentialité';

    protected static ?int $navigationSort = 31;

    protected static ?string $recordTitleAttribute = 'request_type';

    protected static ?string $model = CampusPrivacyRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLockClosed;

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
        return CampusPrivacyRequestForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CampusPrivacyRequestInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CampusPrivacyRequestsTable::configure($table);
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
            'index' => ListCampusPrivacyRequests::route('/'),
            'create' => CreateCampusPrivacyRequest::route('/create'),
            'view' => ViewCampusPrivacyRequest::route('/{record}'),
            'edit' => EditCampusPrivacyRequest::route('/{record}/edit'),
        ];
    }
}
