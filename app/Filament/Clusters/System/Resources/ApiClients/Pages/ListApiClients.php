<?php

namespace App\Filament\Clusters\System\Resources\ApiClients\Pages;

use App\Filament\Clusters\System\Resources\ApiClients\ApiClientResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListApiClients extends ListRecords
{
    protected static string $resource = ApiClientResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
