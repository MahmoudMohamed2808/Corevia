<?php

namespace App\Filament\Clusters\System\Resources\AuditLogs\Pages;

use App\Filament\Clusters\System\Resources\AuditLogs\AuditLogResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAuditLog extends CreateRecord
{
    protected static string $resource = AuditLogResource::class;
}
