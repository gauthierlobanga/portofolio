<?php

namespace App\Filament\Resources\CampusPrivacyRequests\Pages;

use App\Filament\Resources\CampusPrivacyRequests\CampusPrivacyRequestResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditCampusPrivacyRequest extends EditRecord
{
    protected static string $resource = CampusPrivacyRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
