<?php

namespace App\Services\Asset;

use App\Enums\WorkOrderType;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\Asset;
use App\Models\AssetMaintenancePlan;
use App\Models\WorkOrder;
use App\Services\Support\ClockService;
use App\Services\Support\TenantManager;
use App\Services\WorkOrder\WorkOrderService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Creates maintenance schedules, calculates the next due date and turns due
 * plans into work orders.
 */
class MaintenancePlanService
{
    public function __construct(
        protected ClockService $clock,
        protected TenantManager $tenants,
        protected WorkOrderService $workOrders,
    ) {}

    /**
     * @param  array{
     *     name: string,
     *     interval_type: string,
     *     interval_value: int,
     *     service_id?: int|null,
     *     last_performed_at?: CarbonInterface|string|null,
     *     next_due_at?: CarbonInterface|string|null,
     *     auto_create_work_order?: bool,
     *     is_active?: bool,
     *     notes?: string|null
     * }  $data
     */
    public function create(Asset $asset, array $data): AssetMaintenancePlan
    {
        $intervalValue = (int) ($data['interval_value'] ?? 0);

        if (trim((string) ($data['name'] ?? '')) === '' || $intervalValue <= 0) {
            throw new ValidationFailedException('A maintenance plan needs a name and a positive interval.');
        }

        $lastPerformedAt = $this->toImmutable($data['last_performed_at'] ?? null);

        return DB::transaction(function () use ($asset, $data, $intervalValue, $lastPerformedAt): AssetMaintenancePlan {
            $plan = AssetMaintenancePlan::query()->create([
                'asset_id' => $asset->id,
                'service_id' => $data['service_id'] ?? null,
                'name' => $data['name'],
                'interval_type' => $data['interval_type'],
                'interval_value' => $intervalValue,
                'last_performed_at' => $lastPerformedAt?->toDateString(),
                'next_due_at' => ($this->toImmutable($data['next_due_at'] ?? null)
                    ?? $this->nextDueFrom($lastPerformedAt ?? $this->clock->today(), $data['interval_type'], $intervalValue))
                    ->toDateString(),
                'auto_create_work_order' => $data['auto_create_work_order'] ?? true,
                'is_active' => $data['is_active'] ?? true,
                'notes' => $data['notes'] ?? null,
            ]);

            return $plan;
        });
    }

    /**
     * Calculates the next due date from the last execution (or the existing due
     * date) using the plan's interval.
     */
    public function nextDue(AssetMaintenancePlan $plan): CarbonImmutable
    {
        $base = $this->toImmutable($plan->last_performed_at) ?? $this->toImmutable($plan->next_due_at) ?? $this->clock->today();

        return $this->nextDueFrom($base, (string) $plan->interval_type, (int) $plan->interval_value);
    }

    /**
     * @return Collection<int, WorkOrder>
     */
    public function generateDueWorkOrders(?CarbonImmutable $asOf = null): Collection
    {
        $asOf ??= $this->clock->today();

        return DB::transaction(function () use ($asOf): Collection {
            $plans = AssetMaintenancePlan::query()
                ->where('is_active', true)
                ->where('auto_create_work_order', true)
                ->whereNotNull('next_due_at')
                ->where('next_due_at', '<=', $asOf)
                ->with('asset')
                ->get();

            /** @var Collection<int, WorkOrder> $created */
            $created = collect();

            foreach ($plans as $plan) {
                $asset = $plan->asset;

                if ($asset === null) {
                    continue;
                }

                $branchId = $asset->customer_site_id !== null
                    ? $asset->site()->value('branch_id')
                    : $this->tenants->branchIds()->first();

                if ($branchId === null) {
                    throw new ValidationFailedException('A branch is required to generate a maintenance work order.');
                }

                $created->push($this->workOrders->create([
                    'customer_id' => $asset->customer_id,
                    'customer_site_id' => $asset->customer_site_id,
                    'asset_id' => $asset->id,
                    'branch_id' => $branchId,
                    'service_id' => $plan->service_id,
                    'work_type' => WorkOrderType::Maintenance,
                    'description' => 'Scheduled maintenance: '.$plan->name,
                ]));

                $plan->last_performed_at = $asOf->toDateString();
                $plan->save();

                $plan->next_due_at = $this->nextDue($plan)->toDateString();
                $plan->save();
            }

            return $created;
        });
    }

    private function nextDueFrom(CarbonImmutable $base, string $intervalType, int $intervalValue): CarbonImmutable
    {
        return match ($intervalType) {
            'DAYS' => $base->addDays($intervalValue),
            'WEEKS' => $base->addWeeks($intervalValue),
            'MONTHS' => $base->addMonths($intervalValue),
            'YEARS' => $base->addYears($intervalValue),
            default => throw new ValidationFailedException('Unsupported maintenance interval type.'),
        };
    }

    private function toImmutable(mixed $date): ?CarbonImmutable
    {
        if ($date === null) {
            return null;
        }

        return $date instanceof CarbonImmutable ? $date : CarbonImmutable::instance($date);
    }
}
