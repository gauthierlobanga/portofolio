<?php

namespace App\Filament\Resources\TrainerAvailabilities\Pages;

use App\Filament\Resources\TrainerAvailabilities\TrainerAvailabilityResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTrainerAvailability extends EditRecord
{
    protected static string $resource = TrainerAvailabilityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
