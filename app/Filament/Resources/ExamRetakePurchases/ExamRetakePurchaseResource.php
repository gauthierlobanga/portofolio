<?php

namespace App\Filament\Resources\ExamRetakePurchases;

use App\Filament\Resources\ExamRetakePurchases\Pages\ListExamRetakePurchases;
use App\Filament\Resources\ExamRetakePurchases\Tables\ExamRetakePurchasesTable;
use App\Models\ExamRetakePurchase;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ExamRetakePurchaseResource extends Resource
{
    protected static ?string $model = ExamRetakePurchase::class;

    protected static ?string $navigationLabel = 'Reprises d’examen';

    protected static ?string $modelLabel = 'reprise d’examen';

    public static function canViewAny(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function table(Table $table): Table
    {
        return ExamRetakePurchasesTable::configure($table);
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
            'index' => ListExamRetakePurchases::route('/'),
        ];
    }
}
