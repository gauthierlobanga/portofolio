<?php

namespace App\Filament\Resources\CampusJournalEntries\Pages;

use App\Filament\Resources\CampusJournalEntries\CampusJournalEntryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCampusJournalEntries extends ListRecords
{
    protected static string $resource = CampusJournalEntryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
