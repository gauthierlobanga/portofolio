<?php

namespace App\Filament\Resources\UserProjectSubmissionVersions\Pages;

use App\Filament\Resources\UserProjectSubmissionVersions\UserProjectSubmissionVersionResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditUserProjectSubmissionVersion extends EditRecord
{
    protected static string $resource = UserProjectSubmissionVersionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
