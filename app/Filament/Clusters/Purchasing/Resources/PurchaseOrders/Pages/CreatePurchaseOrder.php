<?php

namespace App\Filament\Clusters\Purchasing\Resources\PurchaseOrders\Pages;

use App\Filament\Clusters\Purchasing\Resources\PurchaseOrders\PurchaseOrderResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePurchaseOrder extends CreateRecord
{
    protected static string $resource = PurchaseOrderResource::class;
}
