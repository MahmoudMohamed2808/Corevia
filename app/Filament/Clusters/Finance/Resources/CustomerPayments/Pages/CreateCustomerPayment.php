<?php

namespace App\Filament\Clusters\Finance\Resources\CustomerPayments\Pages;

use App\Filament\Clusters\Finance\Resources\CustomerPayments\CustomerPaymentResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCustomerPayment extends CreateRecord
{
    protected static string $resource = CustomerPaymentResource::class;
}
