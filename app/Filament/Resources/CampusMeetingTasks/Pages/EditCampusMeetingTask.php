<?php

namespace App\Filament\Resources\CampusMeetingTasks\Pages;

use App\Filament\Resources\CampusMeetingTasks\CampusMeetingTaskResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCampusMeetingTask extends EditRecord
{
    protected static string $resource = CampusMeetingTaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
