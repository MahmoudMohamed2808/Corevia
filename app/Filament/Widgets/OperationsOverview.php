<?php

namespace App\Filament\Widgets;

use App\Enums\WorkOrderStatus;
use App\Models\WorkOrder;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OperationsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $today = now()->toDateString();

        return [
            Stat::make('Today', WorkOrder::query()->whereDate('created_at', $today)->count())
                ->description('Work orders created today')
                ->icon('heroicon-o-clipboard-document-list'),
            Stat::make('Unassigned', WorkOrder::query()
                ->whereIn('status', [WorkOrderStatus::Draft->value, WorkOrderStatus::Scheduled->value])
                ->doesntHave('assignments')
                ->count())
                ->description('Waiting for a technician')
                ->color('warning')
                ->icon('heroicon-o-user-plus'),
            Stat::make('Overdue', WorkOrder::query()
                ->whereNotNull('sla_due_at')
                ->where('sla_due_at', '<', now())
                ->whereNotIn('status', [WorkOrderStatus::Completed->value, WorkOrderStatus::Closed->value, WorkOrderStatus::Cancelled->value])
                ->count())
                ->description('Past SLA')
                ->color('danger')
                ->icon('heroicon-o-clock'),
        ];
    }
}
