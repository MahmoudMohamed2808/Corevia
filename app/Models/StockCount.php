<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\HasSequenceNumber;
use App\Models\Concerns\HasStateMachine;
use Database\Factories\StockCountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockCount extends Model
{
    /** @use HasFactory<StockCountFactory> */
    use Auditable, BelongsToTenant, HasFactory, HasPublicId, HasSequenceNumber, HasStateMachine;

    /** @var array<int, string> */
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function documentType(): string
    {
        return 'stock_count';
    }

    public function sequenceNumberColumn(): string
    {
        return 'count_number';
    }

    /** @return BelongsTo<Warehouse, $this> */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /** @return HasMany<StockCountItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(StockCountItem::class);
    }

    /** @return BelongsTo<TenantMembership, $this> */
    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(TenantMembership::class, 'posted_by_membership_id');
    }
}
