<?php

namespace App\Filament\Clusters\Catalogue\Resources\ServiceCategories\Pages;

use App\Filament\Clusters\Catalogue\Resources\ServiceCategories\ServiceCategoryResource;
use Filament\Resources\Pages\CreateRecord;

class CreateServiceCategory extends CreateRecord
{
    protected static string $resource = ServiceCategoryResource::class;
}
