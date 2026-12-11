<?php

namespace App\Filament\Resources\FormationCertificates\Pages;

use App\Filament\Resources\FormationCertificates\FormationCertificateResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewFormationCertificate extends ViewRecord
{
    protected static string $resource = FormationCertificateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
