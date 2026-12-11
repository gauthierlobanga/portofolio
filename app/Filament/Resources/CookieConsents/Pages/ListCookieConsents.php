<?php

namespace App\Filament\Resources\CookieConsents\Pages;

use App\Filament\Resources\CookieConsents\CookieConsentResource;
use Filament\Resources\Pages\ListRecords;

class ListCookieConsents extends ListRecords
{
    protected static string $resource = CookieConsentResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
