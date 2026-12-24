<?php

namespace App\Filament\Resources\CampusCohortMembers;

use App\Enums\NavigationGroup;
use App\Filament\Resources\CampusCohortMembers\Pages\CreateCampusCohortMember;
use App\Filament\Resources\CampusCohortMembers\Pages\EditCampusCohortMember;
use App\Filament\Resources\CampusCohortMembers\Pages\ListCampusCohortMembers;
use App\Filament\Resources\CampusCohortMembers\Schemas\CampusCohortMemberForm;
use App\Filament\Resources\CampusCohortMembers\Tables\CampusCohortMembersTable;
use App\Models\CampusCohortMember;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CampusCohortMemberResource extends Resource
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

    protected static ?string $model = CampusCohortMember::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUser;

    public static function form(Schema $schema): Schema
    {
        return CampusCohortMemberForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CampusCohortMembersTable::configure($table);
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
            'index' => ListCampusCohortMembers::route('/'),
            'create' => CreateCampusCohortMember::route('/create'),
            'edit' => EditCampusCohortMember::route('/{record}/edit'),
        ];
    }
}
