<?php

namespace App\Filament\Resources\PlatformAiRequests\Pages;

use App\Filament\Resources\PlatformAiRequests\PlatformAiRequestResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPlatformAiRequests extends ListRecords
{
    protected static string $resource = PlatformAiRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
