<?php

namespace App\Filament\Resources\PlatformUserConsents\Pages;

use App\Filament\Resources\PlatformUserConsents\PlatformUserConsentResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPlatformUserConsent extends EditRecord
{
    protected static string $resource = PlatformUserConsentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
