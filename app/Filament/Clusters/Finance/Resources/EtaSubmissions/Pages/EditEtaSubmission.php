<?php

namespace App\Filament\Clusters\Finance\Resources\EtaSubmissions\Pages;

use App\Filament\Clusters\Finance\Resources\EtaSubmissions\EtaSubmissionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditEtaSubmission extends EditRecord
{
    protected static string $resource = EtaSubmissionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
