<?php

namespace App\Filament\Clusters\Finance\Resources\CustomerInvoices\Pages;

use App\Filament\Clusters\Finance\Resources\CustomerInvoices\CustomerInvoiceResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCustomerInvoice extends CreateRecord
{
    protected static string $resource = CustomerInvoiceResource::class;
}
