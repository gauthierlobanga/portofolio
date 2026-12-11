<?php

namespace App\Filament\Resources\FormationCertificates\Pages;

use App\Filament\Resources\FormationCertificates\FormationCertificateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFormationCertificates extends ListRecords
{
    protected static string $resource = FormationCertificateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
