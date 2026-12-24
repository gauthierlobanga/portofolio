<?php

namespace App\Filament\Resources\LocalizedContentTranslations\Pages;

use App\Filament\Resources\LocalizedContentTranslations\LocalizedContentTranslationResource;
use Filament\Resources\Pages\ListRecords;

class ListLocalizedContentTranslations extends ListRecords
{
    protected static string $resource = LocalizedContentTranslationResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
