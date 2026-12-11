<?php

namespace App\Filament\Resources\UserProjectSubmissionVersions\Pages;

use App\Filament\Resources\UserProjectSubmissionVersions\UserProjectSubmissionVersionResource;
use Filament\Resources\Pages\ViewRecord;

class ViewUserProjectSubmissionVersion extends ViewRecord
{
    protected static string $resource = UserProjectSubmissionVersionResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
