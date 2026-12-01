<?php

namespace App\Filament\Clusters\System\Resources\SyncConflicts\Pages;

use App\Filament\Clusters\System\Resources\SyncConflicts\SyncConflictResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSyncConflicts extends ListRecords
{
    protected static string $resource = SyncConflictResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
