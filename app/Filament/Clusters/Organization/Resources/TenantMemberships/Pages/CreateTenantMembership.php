<?php

namespace App\Filament\Clusters\Organization\Resources\TenantMemberships\Pages;

use App\Filament\Clusters\Organization\Resources\TenantMemberships\TenantMembershipResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTenantMembership extends CreateRecord
{
    protected static string $resource = TenantMembershipResource::class;
}
