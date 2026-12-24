<?php

namespace App\Filament\Resources\CampusPrivacyRequests\Pages;

use App\Filament\Resources\CampusPrivacyRequests\CampusPrivacyRequestResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCampusPrivacyRequests extends ListRecords
{
    protected static string $resource = CampusPrivacyRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
