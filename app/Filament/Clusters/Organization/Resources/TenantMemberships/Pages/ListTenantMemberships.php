<?php

namespace App\Filament\Clusters\Organization\Resources\TenantMemberships\Pages;

use App\Filament\Clusters\Organization\Resources\TenantMemberships\TenantMembershipResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTenantMemberships extends ListRecords
{
    protected static string $resource = TenantMembershipResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
