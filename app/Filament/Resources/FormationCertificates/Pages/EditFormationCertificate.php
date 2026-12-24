<?php

namespace App\Filament\Resources\FormationCertificates\Pages;

use App\Filament\Resources\FormationCertificates\FormationCertificateResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditFormationCertificate extends EditRecord
{
    protected static string $resource = FormationCertificateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
