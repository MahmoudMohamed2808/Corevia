<?php

namespace App\Filament\Clusters\Customers\Resources\Customers\Pages;

use App\Filament\Clusters\Customers\Resources\Customers\CustomerResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCustomer extends CreateRecord
{
    protected static string $resource = CustomerResource::class;
}
