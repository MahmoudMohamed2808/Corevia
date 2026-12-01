<?php

namespace App\Filament\Clusters\Purchasing\Resources\GoodsReceipts\Pages;

use App\Filament\Clusters\Purchasing\Resources\GoodsReceipts\GoodsReceiptResource;
use Filament\Resources\Pages\CreateRecord;

class CreateGoodsReceipt extends CreateRecord
{
    protected static string $resource = GoodsReceiptResource::class;
}
