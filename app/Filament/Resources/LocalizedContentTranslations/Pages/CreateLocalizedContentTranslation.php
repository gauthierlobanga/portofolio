<?php

namespace App\Filament\Resources\LocalizedContentTranslations\Pages;

use App\Filament\Resources\LocalizedContentTranslations\LocalizedContentTranslationResource;
use Filament\Resources\Pages\CreateRecord;

class CreateLocalizedContentTranslation extends CreateRecord
{
    protected static string $resource = LocalizedContentTranslationResource::class;
}
