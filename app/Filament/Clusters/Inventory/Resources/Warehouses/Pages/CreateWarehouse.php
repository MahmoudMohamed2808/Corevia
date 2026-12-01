<?php

namespace App\Filament\Clusters\Inventory\Resources\Warehouses\Pages;

use App\Filament\Clusters\Inventory\Resources\Warehouses\WarehouseResource;
use Filament\Resources\Pages\CreateRecord;

class CreateWarehouse extends CreateRecord
{
    protected static string $resource = WarehouseResource::class;
}
