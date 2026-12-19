<?php

namespace App\Filament\Resources\CampusMeetingTasks;

use App\Enums\NavigationGroup;
use App\Filament\Resources\CampusMeetingTasks\Pages\CreateCampusMeetingTask;
use App\Filament\Resources\CampusMeetingTasks\Pages\EditCampusMeetingTask;
use App\Filament\Resources\CampusMeetingTasks\Pages\ListCampusMeetingTasks;
use App\Filament\Resources\CampusMeetingTasks\Schemas\CampusMeetingTaskForm;
use App\Filament\Resources\CampusMeetingTasks\Tables\CampusMeetingTasksTable;
use App\Models\CampusMeetingTask;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CampusMeetingTaskResource extends Resource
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

    protected static ?string $model = CampusMeetingTask::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    public static function form(Schema $schema): Schema
    {
        return CampusMeetingTaskForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CampusMeetingTasksTable::configure($table);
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
            'index' => ListCampusMeetingTasks::route('/'),
            'create' => CreateCampusMeetingTask::route('/create'),
            'edit' => EditCampusMeetingTask::route('/{record}/edit'),
        ];
    }
}
