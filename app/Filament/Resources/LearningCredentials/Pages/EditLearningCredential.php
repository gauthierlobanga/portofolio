<?php

namespace App\Filament\Resources\LearningCredentials\Pages;

use App\Filament\Resources\LearningCredentials\LearningCredentialResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLearningCredential extends EditRecord
{
    protected static string $resource = LearningCredentialResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
