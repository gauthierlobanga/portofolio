<?php

namespace App\Filament\Resources\RewardCatalogItems\Pages;

use App\Filament\Resources\RewardCatalogItems\RewardCatalogItemResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRewardCatalogItems extends ListRecords
{
    protected static string $resource = RewardCatalogItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
