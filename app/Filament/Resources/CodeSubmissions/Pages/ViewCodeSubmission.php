<?php

namespace App\Filament\Resources\CodeSubmissions\Pages;

use App\Filament\Resources\CodeSubmissions\CodeSubmissionResource;
use Filament\Resources\Pages\ViewRecord;

class ViewCodeSubmission extends ViewRecord
{
    protected static string $resource = CodeSubmissionResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
