<?php

namespace App\Filament\Clusters\System\Resources\ApiClients\Pages;

use App\Filament\Clusters\System\Resources\ApiClients\ApiClientResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditApiClient extends EditRecord
{
    protected static string $resource = ApiClientResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
