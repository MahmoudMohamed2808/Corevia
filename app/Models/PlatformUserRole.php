<?php

namespace App\Models;

use Database\Factories\PlatformUserRoleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformUserRole extends Model
{
    /** @use HasFactory<PlatformUserRoleFactory> */
    use HasFactory;

    /** @var array<int, string> */
    protected $guarded = [];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<PlatformRole, $this> */
    public function role(): BelongsTo
    {
        return $this->belongsTo(PlatformRole::class);
    }
}
