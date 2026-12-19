<?php

namespace App\Filament\Resources\PlatformAuditLogs\Pages;

use App\Filament\Resources\CampusLearning\Pages\ListCampusResourceRecords;
use App\Filament\Resources\PlatformAuditLogs\PlatformAuditLogResource;
use Filament\Actions\CreateAction;

class ListPlatformAuditLogs extends ListCampusResourceRecords
{
    protected static string $resource = PlatformAuditLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
