<?php

namespace App\Filament\Resources\PlanAbonnements\Pages;

use App\Filament\Resources\PlanAbonnements\PlanAbonnementResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPlanAbonnements extends ListRecords
{
    protected static string $resource = PlanAbonnementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
