<?php

namespace App\Filament\Resources\FormationChapters\Pages;

use App\Filament\Resources\FormationChapters\FormationChapterResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFormationChapter extends EditRecord
{
    protected static string $resource = FormationChapterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
