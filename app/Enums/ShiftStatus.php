<?php

namespace App\Enums;

enum ShiftStatus: string
{
    case Scheduled = 'SCHEDULED';
    case Confirmed = 'CONFIRMED';
    case Cancelled = 'CANCELLED';
    case Completed = 'COMPLETED';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Scheduled->value => 'مجدول',
            self::Confirmed->value => 'مؤكد',
            self::Cancelled->value => 'ملغي',
            self::Completed->value => 'مكتمل',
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
            self::Scheduled->value => 'info',
            self::Confirmed->value => 'primary',
            self::Cancelled->value => 'danger',
            self::Completed->value => 'success',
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
            self::Scheduled->value => [self::Confirmed->value, self::Completed->value, self::Cancelled->value],
            self::Confirmed->value => [self::Completed->value, self::Cancelled->value],
            self::Cancelled->value => [],
            self::Completed->value => [],
        ];
    }

    public function isFinal(): bool
    {
        return self::allowedTransitions()[$this->value] === [];
    }
}
