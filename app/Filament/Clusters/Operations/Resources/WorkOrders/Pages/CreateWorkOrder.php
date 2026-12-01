<?php

namespace App\Filament\Clusters\Operations\Resources\WorkOrders\Pages;

use App\Filament\Clusters\Operations\Resources\WorkOrders\WorkOrderResource;
use Filament\Resources\Pages\CreateRecord;

class CreateWorkOrder extends CreateRecord
{
    protected static string $resource = WorkOrderResource::class;
}
