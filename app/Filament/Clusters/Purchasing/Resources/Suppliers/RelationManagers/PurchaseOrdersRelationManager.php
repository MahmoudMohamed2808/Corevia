<?php

namespace App\Filament\Clusters\Purchasing\Resources\Suppliers\RelationManagers;

use App\Filament\Clusters\Purchasing\Resources\PurchaseOrders\PurchaseOrderResource;
use Filament\Resources\RelationManagers\RelationManager;

class PurchaseOrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'purchaseOrders';

    protected static ?string $relatedResource = PurchaseOrderResource::class;
}
