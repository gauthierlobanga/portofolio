<?php

namespace App\Filament\Resources\CodeSubmissions\Pages;

use App\Filament\Resources\CodeSubmissions\CodeSubmissionResource;
use Filament\Resources\Pages\ListRecords;

class ListCodeSubmissions extends ListRecords
{
    protected static string $resource = CodeSubmissionResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
