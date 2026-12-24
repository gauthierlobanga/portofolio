<?php

namespace App\Filament\Resources\CareerOpportunityApplications\Pages;

use App\Filament\Resources\CareerOpportunityApplications\CareerOpportunityApplicationResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCareerOpportunityApplication extends EditRecord
{
    protected static string $resource = CareerOpportunityApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
