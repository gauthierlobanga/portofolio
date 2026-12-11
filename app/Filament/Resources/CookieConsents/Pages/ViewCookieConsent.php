<?php

namespace App\Filament\Resources\CookieConsents\Pages;

use App\Filament\Resources\CookieConsents\CookieConsentResource;
use Filament\Resources\Pages\ViewRecord;

class ViewCookieConsent extends ViewRecord
{
    protected static string $resource = CookieConsentResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
