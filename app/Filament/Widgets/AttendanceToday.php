<?php

namespace App\Filament\Widgets;

use App\Models\AttendanceRecord;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AttendanceToday extends BaseWidget
{
    protected function getStats(): array
    {
        $today = now()->toDateString();

        $query = AttendanceRecord::query()->whereDate('attendance_date', $today);

        return [
            Stat::make('Present', (clone $query)->where('attendance_status', 'PRESENT')->count())->color('success'),
            Stat::make('Late', (clone $query)->where('attendance_status', 'LATE')->count())->color('warning'),
            Stat::make('Absent', (clone $query)->where('attendance_status', 'ABSENT')->count())->color('danger'),
            Stat::make('Pending review', (clone $query)->where('validation_status', 'PENDING')->count())->color('info'),
        ];
    }
}
