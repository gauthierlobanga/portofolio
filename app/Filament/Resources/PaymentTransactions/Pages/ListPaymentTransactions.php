<?php

namespace App\Filament\Resources\PaymentTransactions\Pages;

use App\Filament\Resources\CampusLearning\Pages\ListCampusResourceRecords;
use App\Filament\Resources\PaymentTransactions\PaymentTransactionResource;
use Filament\Actions\CreateAction;

class ListPaymentTransactions extends ListCampusResourceRecords
{
    protected static string $resource = PaymentTransactionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
