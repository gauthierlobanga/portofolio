<?php

namespace App\Filament\Resources\LocalizedContentTranslations\Pages;

use App\Filament\Resources\LocalizedContentTranslations\LocalizedContentTranslationResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditLocalizedContentTranslation extends EditRecord
{
    protected static string $resource = LocalizedContentTranslationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
        ];
    }
}
