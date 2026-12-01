<?php

namespace App\Services\WorkOrder;

use App\Exceptions\Domain\DuplicateOperationException;
use App\Models\ServiceReport;
use App\Models\WorkOrder;
use App\Models\WorkOrderCompletion;
use App\Services\Support\ClockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Freezes a work order's details into a report snapshot and issues it.
 */
class ServiceReportService
{
    public function __construct(protected ClockService $clock) {}

    public function generate(WorkOrder $workOrder, ?string $summary = null): ServiceReport
    {
        return DB::transaction(function () use ($workOrder, $summary): ServiceReport {
            /** @var WorkOrderCompletion|null $completion */
            $completion = $workOrder->completion()->first();

            $snapshot = [
                'work_order_id' => $workOrder->id,
                'work_order_number' => $workOrder->work_order_number,
                'status' => $workOrder->status->value,
                'work_type' => $workOrder->work_type->value,
                'priority' => $workOrder->priority->value,
                'customer_id' => $workOrder->customer_id,
                'branch_id' => $workOrder->branch_id,
                'asset_id' => $workOrder->asset_id,
                'description' => $workOrder->description,
                'summary' => $summary ?? $workOrder->description,
                'estimated_total' => (float) $workOrder->estimated_total,
                'actual_total' => $workOrder->actual_total === null ? null : (float) $workOrder->actual_total,
                'items' => $workOrder->items()
                    ->get(['description', 'item_type', 'quantity', 'unit_price', 'line_total'])
                    ->map(fn (object $item): array => [
                        'description' => $item->description,
                        'item_type' => $item->item_type,
                        'quantity' => (float) $item->quantity,
                        'unit_price' => (float) $item->unit_price,
                        'line_total' => (float) $item->line_total,
                    ])
                    ->all(),
                'visits' => $workOrder->visits()
                    ->get(['status', 'scheduled_start_at', 'checked_in_at', 'checked_out_at', 'source'])
                    ->map(fn (object $visit): array => [
                        'status' => $visit->status instanceof \BackedEnum ? $visit->status->value : $visit->status,
                        'checked_in_at' => $visit->checked_in_at?->toIso8601String(),
                        'checked_out_at' => $visit->checked_out_at?->toIso8601String(),
                        'source' => $visit->source,
                    ])
                    ->all(),
                'completion' => $completion === null ? null : [
                    'completed_at' => $completion->completed_at?->toIso8601String(),
                    'work_summary' => $completion->work_summary,
                    'first_time_fix' => $completion->first_time_fix,
                    'customer_rating' => $completion->customer_rating,
                ],
                'generated_at' => $this->clock->now()->toIso8601String(),
            ];

            // ServiceReport does not use HasSequenceNumber, so its number is
            // generated here rather than stored from user input.
            return ServiceReport::query()->create([
                'work_order_id' => $workOrder->id,
                'report_number' => 'SR-'.strtoupper((string) Str::ulid()),
                'status' => 'DRAFT',
                'snapshot' => $snapshot,
                'issued_at' => null,
            ]);
        });
    }

    public function issue(ServiceReport $report): ServiceReport
    {
        if ($report->status !== 'DRAFT') {
            throw new DuplicateOperationException('This service report has already been issued.');
        }

        return DB::transaction(function () use ($report): ServiceReport {
            $report->status = 'ISSUED';
            $report->issued_at = $this->clock->now();
            $report->save();

            return $report;
        });
    }

    /**
     * Renders the persisted snapshot as plain text; the snapshot itself is not
     * mutated so a report stays an immutable record of the work order.
     */
    public function render(ServiceReport $report): string
    {
        /** @var array<string, mixed> $snapshot */
        $snapshot = $report->snapshot ?? [];

        $lines = [
            'Service Report '.($snapshot['report_number'] ?? $report->report_number),
            'Work order: '.($snapshot['work_order_number'] ?? ''),
            'Generated at: '.($snapshot['generated_at'] ?? ''),
            '',
            (string) ($snapshot['summary'] ?? ''),
            '',
        ];

        /** @var array<int, array<string, mixed>> $items */
        $items = $snapshot['items'] ?? [];

        foreach ($items as $item) {
            $lines[] = sprintf(
                '- %s: %s x %s = %s',
                (string) ($item['description'] ?? $item['item_type'] ?? ''),
                (string) ($item['quantity'] ?? ''),
                (string) ($item['unit_price'] ?? ''),
                (string) ($item['line_total'] ?? ''),
            );
        }

        $lines[] = '';
        $lines[] = 'Total: '.(string) ($snapshot['actual_total'] ?? $snapshot['estimated_total'] ?? '');

        return implode(PHP_EOL, $lines);
    }
}
