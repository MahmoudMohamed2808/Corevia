<?php

namespace App\Models;

use App\Enums\DeviceStatus;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasPublicId;
use Database\Factories\DeviceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Device extends Model
{
    /** @use HasFactory<DeviceFactory> */
    use BelongsToTenant, HasFactory, HasPublicId;

    /** @var array<int, string> */
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => DeviceStatus::class,
            'last_seen_at' => 'datetime',
            'last_sync_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return HasMany<SyncBatch, $this> */
    public function batches(): HasMany
    {
        return $this->hasMany(SyncBatch::class, 'device_id');
    }

    /** @return HasMany<DeviceSyncCursor, $this> */
    public function cursors(): HasMany
    {
        return $this->hasMany(DeviceSyncCursor::class, 'device_id');
    }

    /** @return HasMany<SyncOperation, $this> */
    public function operations(): HasMany
    {
        return $this->hasMany(SyncOperation::class, 'device_id');
    }

    /** @return HasManyThrough<SyncConflict, SyncOperation, $this> */
    public function conflicts(): HasManyThrough
    {
        return $this->hasManyThrough(
            SyncConflict::class,
            SyncOperation::class,
            'device_id',
            'sync_operation_id',
        );
    }
}
