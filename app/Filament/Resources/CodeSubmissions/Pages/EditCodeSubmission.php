<?php

namespace App\Filament\Resources\CodeSubmissions\Pages;

use App\Filament\Resources\CodeSubmissions\CodeSubmissionResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditCodeSubmission extends EditRecord
{
    protected static string $resource = CodeSubmissionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
