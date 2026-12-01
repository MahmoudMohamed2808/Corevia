<?php

namespace App\Models;

use Database\Factories\PlatformRolePermissionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformRolePermission extends Model
{
    /** @use HasFactory<PlatformRolePermissionFactory> */
    use HasFactory;

    /** @var array<int, string> */
    protected $guarded = [];

    /** @return BelongsTo<PlatformRole, $this> */
    public function role(): BelongsTo
    {
        return $this->belongsTo(PlatformRole::class);
    }

    /** @return BelongsTo<PlatformPermission, $this> */
    public function permission(): BelongsTo
    {
        return $this->belongsTo(PlatformPermission::class);
    }
}
