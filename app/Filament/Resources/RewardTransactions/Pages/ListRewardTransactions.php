<?php

namespace App\Filament\Resources\RewardTransactions\Pages;

use App\Filament\Resources\RewardTransactions\RewardTransactionResource;
use Filament\Resources\Pages\ListRecords;

class ListRewardTransactions extends ListRecords
{
    protected static string $resource = RewardTransactionResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
