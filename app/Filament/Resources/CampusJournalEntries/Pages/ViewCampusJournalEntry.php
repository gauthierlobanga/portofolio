<?php

namespace App\Filament\Resources\CampusJournalEntries\Pages;

use App\Filament\Resources\CampusJournalEntries\CampusJournalEntryResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewCampusJournalEntry extends ViewRecord
{
    protected static string $resource = CampusJournalEntryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
