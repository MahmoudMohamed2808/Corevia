<?php

namespace App\Filament\Clusters\Purchasing\Resources\SupplierInvoices\Pages;

use App\Filament\Clusters\Purchasing\Resources\SupplierInvoices\SupplierInvoiceResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSupplierInvoice extends CreateRecord
{
    protected static string $resource = SupplierInvoiceResource::class;
}
