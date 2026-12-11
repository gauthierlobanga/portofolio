<?php

namespace App\Filament\Resources\PostRevisions\Pages;

use App\Filament\Resources\PostRevisions\PostRevisionResource;
use Filament\Resources\Pages\ViewRecord;

class ViewPostRevision extends ViewRecord
{
    protected static string $resource = PostRevisionResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
