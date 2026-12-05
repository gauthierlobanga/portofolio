<?php

namespace App\Filament\Resources\PlanAbonnements\Pages;

use App\Filament\Resources\PlanAbonnements\PlanAbonnementResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditPlanAbonnement extends EditRecord
{
    protected static string $resource = PlanAbonnementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
