<?php

namespace App\Filament\Clusters\Purchasing\Resources\PurchaseOrders\RelationManagers;

use App\Filament\Clusters\Purchasing\Resources\GoodsReceipts\GoodsReceiptResource;
use Filament\Resources\RelationManagers\RelationManager;

class ReceiptsRelationManager extends RelationManager
{
    protected static string $relationship = 'receipts';

    protected static ?string $relatedResource = GoodsReceiptResource::class;
}
