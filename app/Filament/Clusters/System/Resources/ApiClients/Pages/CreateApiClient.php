<?php

namespace App\Filament\Clusters\System\Resources\ApiClients\Pages;

use App\Filament\Clusters\System\Resources\ApiClients\ApiClientResource;
use Filament\Resources\Pages\CreateRecord;

class CreateApiClient extends CreateRecord
{
    protected static string $resource = ApiClientResource::class;
}
