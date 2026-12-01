<?php

namespace App\Filament\Clusters\Team\Resources\TechnicianProfiles\Pages;

use App\Filament\Clusters\Team\Resources\TechnicianProfiles\TechnicianProfileResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTechnicianProfile extends CreateRecord
{
    protected static string $resource = TechnicianProfileResource::class;
}
