<?php

namespace App\Filament\Resources\LocalizedContentTranslations\Pages;

use App\Filament\Resources\LocalizedContentTranslations\LocalizedContentTranslationResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewLocalizedContentTranslation extends ViewRecord
{
    protected static string $resource = LocalizedContentTranslationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
