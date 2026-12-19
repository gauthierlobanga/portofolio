<?php

namespace App\Filament\Resources\FormationCertificates;

use App\Enums\NavigationGroup;
use App\Filament\Resources\FormationCertificates\Pages\CreateFormationCertificate;
use App\Filament\Resources\FormationCertificates\Pages\EditFormationCertificate;
use App\Filament\Resources\FormationCertificates\Pages\ListFormationCertificates;
use App\Filament\Resources\FormationCertificates\Pages\ViewFormationCertificate;
use App\Filament\Resources\FormationCertificates\Schemas\FormationCertificateForm;
use App\Filament\Resources\FormationCertificates\Schemas\FormationCertificateInfolist;
use App\Filament\Resources\FormationCertificates\Tables\FormationCertificatesTable;
use App\Models\FormationCertificate;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class FormationCertificateResource extends Resource
{
    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Content;

    protected static ?string $navigationLabel = 'Certificats de formation';

    protected static ?string $modelLabel = 'certificat';

    protected static ?string $pluralModelLabel = 'certificats';

    protected static ?int $navigationSort = 42;

    protected static ?string $recordTitleAttribute = 'certificate_number';

    protected static ?string $model = FormationCertificate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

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
        return FormationCertificateForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return FormationCertificateInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FormationCertificatesTable::configure($table);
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
            'index' => ListFormationCertificates::route('/'),
            'create' => CreateFormationCertificate::route('/create'),
            'view' => ViewFormationCertificate::route('/{record}'),
            'edit' => EditFormationCertificate::route('/{record}/edit'),
        ];
    }
}
