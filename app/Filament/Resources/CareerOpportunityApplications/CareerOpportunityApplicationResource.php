<?php

namespace App\Filament\Resources\CareerOpportunityApplications;

use App\Enums\NavigationGroup;
use App\Filament\Resources\CareerOpportunityApplications\Pages\CreateCareerOpportunityApplication;
use App\Filament\Resources\CareerOpportunityApplications\Pages\EditCareerOpportunityApplication;
use App\Filament\Resources\CareerOpportunityApplications\Pages\ListCareerOpportunityApplications;
use App\Filament\Resources\CareerOpportunityApplications\Schemas\CareerOpportunityApplicationForm;
use App\Filament\Resources\CareerOpportunityApplications\Tables\CareerOpportunityApplicationsTable;
use App\Models\CareerOpportunityApplication;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CareerOpportunityApplicationResource extends Resource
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

    protected static ?string $model = CareerOpportunityApplication::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    public static function form(Schema $schema): Schema
    {
        return CareerOpportunityApplicationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CareerOpportunityApplicationsTable::configure($table);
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
            'index' => ListCareerOpportunityApplications::route('/'),
            'create' => CreateCareerOpportunityApplication::route('/create'),
            'edit' => EditCareerOpportunityApplication::route('/{record}/edit'),
        ];
    }
}
