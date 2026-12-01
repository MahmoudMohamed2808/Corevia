<?php

namespace App\Filament\Clusters\Purchasing\Resources\SupplierInvoices\Pages;

use App\Filament\Clusters\Purchasing\Resources\SupplierInvoices\SupplierInvoiceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSupplierInvoices extends ListRecords
{
    protected static string $resource = SupplierInvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
