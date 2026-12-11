<?php

namespace App\Filament\Resources\TypeDocumentLegals\Pages;

use App\Filament\Resources\TypeDocumentLegals\TypeDocumentLegalResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewTypeDocumentLegal extends ViewRecord
{
    protected static string $resource = TypeDocumentLegalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
