<?php

namespace App\Console\Commands;

use App\Models\Permission;
use App\Models\PlatformPermission;
use App\Support\PermissionCatalogue;
use Illuminate\Console\Command;

class SyncPermissionsCommand extends Command
{
    protected $signature = 'permissions:sync';

    protected $description = 'Sync the code-defined permission catalogue into the database';

    public function handle(): int
    {
        foreach (PermissionCatalogue::all() as $permission) {
            Permission::query()->updateOrCreate(
                ['code' => $permission['code']],
                ['module' => $permission['module'], 'name' => $permission['name']],
            );
        }

        foreach (PermissionCatalogue::platform() as $permission) {
            PlatformPermission::query()->updateOrCreate(
                ['code' => $permission['code']],
                ['module' => $permission['module'], 'name' => $permission['name']],
            );
        }

        $this->info(sprintf(
            'Synced %d tenant and %d platform permissions.',
            count(PermissionCatalogue::all()),
            count(PermissionCatalogue::platform()),
        ));

        return self::SUCCESS;
    }
}
