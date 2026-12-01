<?php

namespace App\Enums;

enum WorkOrderStatus: string
{
    case Draft = 'DRAFT';
    case Scheduled = 'SCHEDULED';
    case Assigned = 'ASSIGNED';
    case InProgress = 'IN_PROGRESS';
    case OnHold = 'ON_HOLD';
    case Completed = 'COMPLETED';
    case Cancelled = 'CANCELLED';
    case Closed = 'CLOSED';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Draft->value => 'مسودة',
            self::Scheduled->value => 'مجدول',
            self::Assigned->value => 'مُسند',
            self::InProgress->value => 'قيد التنفيذ',
            self::OnHold->value => 'مُعلّق',
            self::Completed->value => 'مكتمل',
            self::Cancelled->value => 'ملغي',
            self::Closed->value => 'مغلق',
        ];
    }

    public function label(): string
    {
        return self::labels()[$this->value] ?? $this->value;
    }

    /** @return array<string, string> */
    public static function colors(): array
    {
        return [
            self::Draft->value => 'gray',
            self::Scheduled->value => 'info',
            self::Assigned->value => 'primary',
            self::InProgress->value => 'warning',
            self::OnHold->value => 'warning',
            self::Completed->value => 'success',
            self::Cancelled->value => 'danger',
            self::Closed->value => 'success',
        ];
    }

    public function color(): string
    {
        return self::colors()[$this->value] ?? 'gray';
    }

    /** @return array<string, array<int, string>> */
    public static function allowedTransitions(): array
    {
        return [
            self::Draft->value => [self::Scheduled->value, self::Assigned->value, self::Cancelled->value],
            self::Scheduled->value => [self::Assigned->value, self::InProgress->value, self::Cancelled->value],
            self::Assigned->value => [self::InProgress->value, self::Scheduled->value, self::Cancelled->value],
            self::InProgress->value => [self::OnHold->value, self::Completed->value, self::Cancelled->value],
            self::OnHold->value => [self::InProgress->value, self::Cancelled->value],
            self::Completed->value => [self::Closed->value],
            self::Cancelled->value => [],
            self::Closed->value => [],
        ];
    }

    public function isFinal(): bool
    {
        return self::allowedTransitions()[$this->value] === [];
    }
}
