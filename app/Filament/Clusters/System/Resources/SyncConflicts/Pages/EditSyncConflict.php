<?php

namespace App\Filament\Clusters\System\Resources\SyncConflicts\Pages;

use App\Filament\Clusters\System\Resources\SyncConflicts\SyncConflictResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSyncConflict extends EditRecord
{
    protected static string $resource = SyncConflictResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
