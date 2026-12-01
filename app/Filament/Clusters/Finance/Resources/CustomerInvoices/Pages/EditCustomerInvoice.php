<?php

namespace App\Filament\Clusters\Finance\Resources\CustomerInvoices\Pages;

use App\Exceptions\Domain\InvoiceImmutableException;
use App\Filament\Clusters\Finance\Resources\CustomerInvoices\CustomerInvoiceResource;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCustomerInvoice extends EditRecord
{
    protected static string $resource = CustomerInvoiceResource::class;

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        if (! CustomerInvoiceResource::isDraft($this->getRecord())) {
            return [];
        }

        return [
            DeleteAction::make(),
        ];
    }

    /**
     * @return array<Action | ActionGroup>
     */
    protected function getFormActions(): array
    {
        if (! CustomerInvoiceResource::isDraft($this->getRecord())) {
            return [$this->getCancelFormAction()];
        }

        return parent::getFormActions();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (! CustomerInvoiceResource::isDraft($this->getRecord())) {
            throw new InvoiceImmutableException('Only draft invoices can be edited.');
        }

        return $data;
    }
}
