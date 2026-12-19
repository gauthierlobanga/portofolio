<?php

namespace App\Filament\Resources\PlatformUserConsents\Pages;

use App\Filament\Resources\PlatformUserConsents\PlatformUserConsentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPlatformUserConsents extends ListRecords
{
    protected static string $resource = PlatformUserConsentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
