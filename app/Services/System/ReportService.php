<?php

namespace App\Services\System;

use App\Exceptions\Domain\ValidationFailedException;
use App\Models\Booking;
use App\Models\CustomerInvoice;
use App\Models\Visit;
use App\Models\WorkOrder;
use App\Services\Support\ClockService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * Declarative catalog. `columns` keeps the exported header stable and
     * `filters` documents what the report accepts.
     *
     * @var array<string, array{name: string, description: string, columns: array<int, string>, filters: array<int, string>}>
     */
    private const CATALOG = [
        'work_orders_by_status' => [
            'name' => 'Work orders by status',
            'description' => 'Count of work orders grouped by their current status.',
            'columns' => ['status', 'total'],
            'filters' => ['from', 'to', 'branch_id'],
        ],
        'bookings_by_status' => [
            'name' => 'Bookings by status',
            'description' => 'Count of bookings grouped by their current status.',
            'columns' => ['status', 'total'],
            'filters' => ['from', 'to', 'branch_id'],
        ],
        'visits_by_status' => [
            'name' => 'Visits by status',
            'description' => 'Count of field visits grouped by their current status.',
            'columns' => ['status', 'total'],
            'filters' => ['from', 'to', 'branch_id'],
        ],
        'invoices_by_status' => [
            'name' => 'Invoices by status',
            'description' => 'Count of customer invoices grouped by their current status.',
            'columns' => ['status', 'total'],
            'filters' => ['from', 'to', 'branch_id'],
        ],
        'invoice_totals' => [
            'name' => 'Invoice totals',
            'description' => 'Number of invoices and their invoiced value for the period.',
            'columns' => ['invoices', 'revenue'],
            'filters' => ['from', 'to', 'branch_id'],
        ],
    ];

    public function __construct(protected ClockService $clock) {}

    /**
     * Run a catalogued report inside the active company scope.
     *
     * @param  array<string, mixed>  $filters
     * @return array{key: string, columns: array<int, string>, rows: array<int, array<string, mixed>>, generated_at: string}
     */
    public function run(string $reportKey, array $filters = []): array
    {
        if (! isset(self::CATALOG[$reportKey])) {
            throw new ValidationFailedException("Unknown report: {$reportKey}");
        }

        $rows = $reportKey === 'invoice_totals'
            ? $this->invoiceTotals($filters)
            : $this->groupedByStatus($reportKey, $filters);

        return [
            'key' => $reportKey,
            'columns' => self::CATALOG[$reportKey]['columns'],
            'rows' => $rows,
            'generated_at' => $this->clock->now()->toIso8601String(),
        ];
    }

    /**
     * @return array<int, array{key: string, name: string, description: string, columns: array<int, string>, filters: array<int, string>}>
     */
    public function catalog(): array
    {
        return array_map(
            static fn (array $definition, string $key): array => ['key' => $key] + $definition,
            self::CATALOG,
            array_keys(self::CATALOG),
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    private function groupedByStatus(string $reportKey, array $filters): array
    {
        /** @var Builder $query */
        $query = match ($reportKey) {
            'work_orders_by_status' => WorkOrder::query(),
            'bookings_by_status' => Booking::query(),
            'visits_by_status' => Visit::query(),
            'invoices_by_status' => CustomerInvoice::query(),
        };

        $this->applyFilters($query, $filters);

        return $query
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->orderBy('status')
            ->get()
            ->map(static fn ($row): array => [
                'status' => (string) $row->status,
                'total' => (int) $row->total,
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    private function invoiceTotals(array $filters): array
    {
        $query = CustomerInvoice::query();
        $this->applyFilters($query, $filters);

        return $query
            ->select(DB::raw('COUNT(*) as invoices'), DB::raw('COALESCE(SUM(total), 0) as revenue'))
            ->get()
            ->map(static fn ($row): array => [
                'invoices' => (int) $row->invoices,
                'revenue' => (float) $row->revenue,
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        $from = $filters['from'] ?? null;
        $to = $filters['to'] ?? null;
        $branchId = $filters['branch_id'] ?? null;

        if ($from !== null && $from !== '') {
            $query->where('created_at', '>=', (string) $from);
        }

        if ($to !== null && $to !== '') {
            $query->where('created_at', '<=', (string) $to);
        }

        if ($branchId !== null && $branchId !== '') {
            $query->where('branch_id', (int) $branchId);
        }
    }
}
