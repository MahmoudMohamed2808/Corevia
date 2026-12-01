<?php

namespace App\Filament\Clusters\System\Resources\SyncConflicts\Pages;

use App\Filament\Clusters\System\Resources\SyncConflicts\SyncConflictResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSyncConflict extends CreateRecord
{
    protected static string $resource = SyncConflictResource::class;
}
