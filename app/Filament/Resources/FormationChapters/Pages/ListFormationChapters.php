<?php

namespace App\Filament\Resources\FormationChapters\Pages;

use App\Filament\Resources\FormationChapters\FormationChapterResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFormationChapters extends ListRecords
{
    protected static string $resource = FormationChapterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
