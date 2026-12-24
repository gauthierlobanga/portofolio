<?php

namespace App\Filament\Resources\CampusPrivacyRequests\Pages;

use App\Filament\Resources\CampusPrivacyRequests\CampusPrivacyRequestResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewCampusPrivacyRequest extends ViewRecord
{
    protected static string $resource = CampusPrivacyRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
