<?php

namespace App\Filament\Resources\CareerOpportunityApplications\Pages;

use App\Filament\Resources\CareerOpportunityApplications\CareerOpportunityApplicationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCareerOpportunityApplications extends ListRecords
{
    protected static string $resource = CareerOpportunityApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
