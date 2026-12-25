<?php

namespace App\Filament\Resources\LearningReleases\Pages;

use App\Filament\Resources\LearningReleases\LearningReleaseResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLearningRelease extends EditRecord
{
    protected static string $resource = LearningReleaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
