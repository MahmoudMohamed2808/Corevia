<?php

namespace App\Models;

use Database\Factories\AuditLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Immutable audit trail. Deliberately has no BelongsToTenant scope: platform
 * events must remain visible alongside tenant events and are filtered
 * explicitly by the caller.
 */
class AuditLog extends Model
{
    /** @use HasFactory<AuditLogFactory> */
    use HasFactory;

    /** @var array<int, string> */
    protected $guarded = [];

    /** The audit_logs table has created_at but no updated_at column. */
    public const UPDATED_AT = null;

    public $timestamps = true;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    /**
     * Keep the stored morph alias in sync with Relation::morphMap() in
     * AppServiceProvider so subject_type stays a short, indexable string.
     */
    public function getMorphClass(): string
    {
        return 'audit';
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
