<?php

namespace App\Filament\Clusters\System\Resources\AuditLogs\Pages;

use App\Filament\Clusters\System\Resources\AuditLogs\AuditLogResource;
use Filament\Resources\Pages\ViewRecord;

class ViewAuditLog extends ViewRecord
{
    protected static string $resource = AuditLogResource::class;
}
