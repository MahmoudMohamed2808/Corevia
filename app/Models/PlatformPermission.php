<?php

namespace App\Models;

use Database\Factories\PlatformPermissionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PlatformPermission extends Model
{
    /** @use HasFactory<PlatformPermissionFactory> */
    use HasFactory;

    /** @var array<int, string> */
    protected $guarded = [];

    /** @return BelongsToMany<PlatformRole, $this> */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(PlatformRole::class, 'platform_role_permissions', 'permission_id', 'role_id');
    }
}
