<?php

namespace App\Filament\Clusters\System\Resources\Webhooks\Pages;

use App\Filament\Clusters\System\Resources\Webhooks\WebhookResource;
use Filament\Resources\Pages\CreateRecord;

class CreateWebhook extends CreateRecord
{
    protected static string $resource = WebhookResource::class;
}
