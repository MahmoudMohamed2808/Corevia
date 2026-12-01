<?php

namespace App\Filament\Clusters\Purchasing\Resources\PurchaseOrders\RelationManagers;

use App\Filament\Clusters\Purchasing\Resources\SupplierInvoices\SupplierInvoiceResource;
use Filament\Resources\RelationManagers\RelationManager;

class InvoicesRelationManager extends RelationManager
{
    protected static string $relationship = 'invoices';

    protected static ?string $relatedResource = SupplierInvoiceResource::class;
}
