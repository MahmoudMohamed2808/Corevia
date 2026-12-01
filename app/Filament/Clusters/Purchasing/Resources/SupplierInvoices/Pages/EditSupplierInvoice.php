<?php

namespace App\Filament\Clusters\Purchasing\Resources\SupplierInvoices\Pages;

use App\Filament\Clusters\Purchasing\Resources\SupplierInvoices\SupplierInvoiceResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSupplierInvoice extends EditRecord
{
    protected static string $resource = SupplierInvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
