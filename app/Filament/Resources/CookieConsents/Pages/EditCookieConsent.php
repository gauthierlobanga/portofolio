<?php

namespace App\Filament\Resources\CookieConsents\Pages;

use App\Filament\Resources\CookieConsents\CookieConsentResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditCookieConsent extends EditRecord
{
    protected static string $resource = CookieConsentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
