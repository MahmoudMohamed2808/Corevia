<?php

namespace App\Filament\Clusters\Organization\Resources\Branches\Pages;

use App\Filament\Clusters\Organization\Resources\Branches\BranchResource;
use Filament\Resources\Pages\CreateRecord;

class CreateBranch extends CreateRecord
{
    protected static string $resource = BranchResource::class;
}
