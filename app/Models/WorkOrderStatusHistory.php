<?php

namespace App\Models;

use App\Enums\WorkOrderStatus;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\WorkOrderStatusHistoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkOrderStatusHistory extends Model
{
    /** @use HasFactory<WorkOrderStatusHistoryFactory> */
    use BelongsToTenant, HasFactory;

    /** @var array<int, string> */
    protected $guarded = [];

    public const UPDATED_AT = null;

    /** The singular table name is not Laravel's pluralised default. */
    protected $table = 'work_order_status_history';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_status' => WorkOrderStatus::class,
            'to_status' => WorkOrderStatus::class,
        ];
    }

    /** @return BelongsTo<WorkOrder, $this> */
    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    /** @return BelongsTo<TenantMembership, $this> */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(TenantMembership::class, 'changed_by_membership_id');
    }
}
