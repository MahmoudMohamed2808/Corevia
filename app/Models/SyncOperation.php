<?php

namespace App\Models;

use App\Enums\SyncStatus;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasPublicId;
use Database\Factories\SyncOperationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SyncOperation extends Model
{
    /** @use HasFactory<SyncOperationFactory> */
    use BelongsToTenant, HasFactory, HasPublicId;

    /** @var array<int, string> */
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sequence_number' => 'int',
            'payload' => 'array',
            'client_created_at' => 'datetime',
            'server_received_at' => 'datetime',
            'processed_at' => 'datetime',
            'status' => SyncStatus::class,
            'result_payload' => 'array',
            'attempts' => 'int',
        ];
    }

    /** @return BelongsTo<SyncBatch, $this> */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(SyncBatch::class, 'sync_batch_id');
    }

    /** @return BelongsTo<Device, $this> */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class, 'device_id');
    }

    /** @return HasMany<SyncConflict, $this> */
    public function conflicts(): HasMany
    {
        return $this->hasMany(SyncConflict::class, 'sync_operation_id');
    }
}
