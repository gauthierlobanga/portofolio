<?php

namespace App\Filament\Resources\PostRevisions\Pages;

use App\Filament\Resources\PostRevisions\PostRevisionResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditPostRevision extends EditRecord
{
    protected static string $resource = PostRevisionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
