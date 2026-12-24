<?php

namespace App\Filament\Resources\CampusJournalEntries\Pages;

use App\Filament\Resources\CampusJournalEntries\CampusJournalEntryResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCampusJournalEntry extends CreateRecord
{
    protected static string $resource = CampusJournalEntryResource::class;
}
