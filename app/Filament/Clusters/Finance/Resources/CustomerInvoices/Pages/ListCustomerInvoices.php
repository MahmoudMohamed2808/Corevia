<?php

namespace App\Filament\Clusters\Finance\Resources\CustomerInvoices\Pages;

use App\Filament\Clusters\Finance\Resources\CustomerInvoices\CustomerInvoiceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCustomerInvoices extends ListRecords
{
    protected static string $resource = CustomerInvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
