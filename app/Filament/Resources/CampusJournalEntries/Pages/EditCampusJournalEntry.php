<?php

namespace App\Filament\Resources\CampusJournalEntries\Pages;

use App\Filament\Resources\CampusJournalEntries\CampusJournalEntryResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditCampusJournalEntry extends EditRecord
{
    protected static string $resource = CampusJournalEntryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
