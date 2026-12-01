<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\PlatformPermission;
use App\Support\PermissionCatalogue;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (PermissionCatalogue::all() as $permission) {
            Permission::query()->updateOrCreate(['code' => $permission['code']], $permission);
        }

        foreach (PermissionCatalogue::platform() as $permission) {
            PlatformPermission::query()->updateOrCreate(['code' => $permission['code']], $permission);
        }
    }
}
