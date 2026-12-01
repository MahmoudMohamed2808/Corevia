<?php

namespace App\Enums;

enum AdjustmentStatus: string
{
    case Pending = 'PENDING';
    case Approved = 'APPROVED';
    case Rejected = 'REJECTED';
    case Cancelled = 'CANCELLED';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Pending->value => 'قيد الانتظار',
            self::Approved->value => 'موافق عليه',
            self::Rejected->value => 'مرفوض',
            self::Cancelled->value => 'ملغي',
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
            self::Pending->value => 'warning',
            self::Approved->value => 'success',
            self::Rejected->value => 'danger',
            self::Cancelled->value => 'gray',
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
            self::Pending->value => [self::Approved->value, self::Rejected->value, self::Cancelled->value],
            self::Approved->value => [],
            self::Rejected->value => [],
            self::Cancelled->value => [],
        ];
    }

    public function isFinal(): bool
    {
        return self::allowedTransitions()[$this->value] === [];
    }
}
