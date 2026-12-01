<?php

namespace App\Filament\Clusters\Team\Resources\TechnicianProfiles\Pages;

use App\Filament\Clusters\Team\Resources\TechnicianProfiles\TechnicianProfileResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditTechnicianProfile extends EditRecord
{
    protected static string $resource = TechnicianProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
