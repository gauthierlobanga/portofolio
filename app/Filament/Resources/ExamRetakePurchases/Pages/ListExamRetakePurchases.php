<?php

namespace App\Filament\Resources\ExamRetakePurchases\Pages;

use App\Filament\Resources\ExamRetakePurchases\ExamRetakePurchaseResource;
use Filament\Resources\Pages\ListRecords;

class ListExamRetakePurchases extends ListRecords
{
    protected static string $resource = ExamRetakePurchaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
        ];
    }
}
