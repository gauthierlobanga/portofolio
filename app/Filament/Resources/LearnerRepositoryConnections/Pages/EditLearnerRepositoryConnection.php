<?php

namespace App\Filament\Resources\LearnerRepositoryConnections\Pages;

use App\Filament\Resources\LearnerRepositoryConnections\LearnerRepositoryConnectionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLearnerRepositoryConnection extends EditRecord
{
    protected static string $resource = LearnerRepositoryConnectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
