<?php

namespace App\Filament\Clusters\Organization\Resources\TenantMemberships\Pages;

use App\Filament\Clusters\Organization\Resources\TenantMemberships\TenantMembershipResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditTenantMembership extends EditRecord
{
    protected static string $resource = TenantMembershipResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
