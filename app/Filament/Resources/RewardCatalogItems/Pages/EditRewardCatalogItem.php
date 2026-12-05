<?php

namespace App\Filament\Resources\RewardCatalogItems\Pages;

use App\Filament\Resources\RewardCatalogItems\RewardCatalogItemResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRewardCatalogItem extends EditRecord
{
    protected static string $resource = RewardCatalogItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
