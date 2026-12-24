<?php

namespace App\Filament\Resources\UserProjectSubmissionVersions\Pages;

use App\Filament\Resources\UserProjectSubmissionVersions\UserProjectSubmissionVersionResource;
use Filament\Resources\Pages\ListRecords;

class ListUserProjectSubmissionVersions extends ListRecords
{
    protected static string $resource = UserProjectSubmissionVersionResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
