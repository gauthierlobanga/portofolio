<?php

namespace App\Filament\Resources\LearningReleases\Pages;

use App\Filament\Resources\LearningReleases\LearningReleaseResource;
use Filament\Resources\Pages\CreateRecord;

class CreateLearningRelease extends CreateRecord
{
    protected static string $resource = LearningReleaseResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();

        return $data;
    }
}
