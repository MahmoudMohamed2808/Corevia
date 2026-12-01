<?php

namespace App\Models;

use App\Enums\ConflictStatus;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\SyncConflictFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SyncConflict extends Model
{
    /** @use HasFactory<SyncConflictFactory> */
    use BelongsToTenant, HasFactory;

    /** @var array<int, string> */
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'server_snapshot' => 'array',
            'client_snapshot' => 'array',
            'resolved_at' => 'datetime',
            'status' => ConflictStatus::class,
        ];
    }

    /** @return BelongsTo<SyncOperation, $this> */
    public function operation(): BelongsTo
    {
        return $this->belongsTo(SyncOperation::class, 'sync_operation_id');
    }

    /** @return BelongsTo<User, $this> */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by_user_id');
    }
}
