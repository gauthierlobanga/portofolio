<?php

namespace App\Filament\Resources\PlatformAiRequests\Pages;

use App\Filament\Resources\PlatformAiRequests\PlatformAiRequestResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPlatformAiRequest extends EditRecord
{
    protected static string $resource = PlatformAiRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
