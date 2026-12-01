<?php

namespace App\Filament\Clusters\Finance\Resources\CustomerPayments\Pages;

use App\Filament\Clusters\Finance\Resources\CustomerPayments\CustomerPaymentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCustomerPayments extends ListRecords
{
    protected static string $resource = CustomerPaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
