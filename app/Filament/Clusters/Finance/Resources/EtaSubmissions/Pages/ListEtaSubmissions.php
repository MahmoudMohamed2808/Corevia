<?php

namespace App\Filament\Clusters\Finance\Resources\EtaSubmissions\Pages;

use App\Filament\Clusters\Finance\Resources\EtaSubmissions\EtaSubmissionResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListEtaSubmissions extends ListRecords
{
    protected static string $resource = EtaSubmissionResource::class;

    /**
     * ETA submissions are created by EtaService only.
     *
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [];
    }
}
