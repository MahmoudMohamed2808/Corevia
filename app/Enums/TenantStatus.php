<?php

namespace App\Enums;

enum TenantStatus: string
{
    case Pending = 'PENDING';
    case Trial = 'TRIAL';
    case Active = 'ACTIVE';
    case Suspended = 'SUSPENDED';
    case Archived = 'ARCHIVED';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Pending->value => 'قيد الانتظار',
            self::Trial->value => 'تجريبي',
            self::Active->value => 'نشط',
            self::Suspended->value => 'موقوف',
            self::Archived->value => 'مؤرشف',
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
            self::Trial->value => 'info',
            self::Active->value => 'success',
            self::Suspended->value => 'danger',
            self::Archived->value => 'gray',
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
            self::Pending->value => [self::Trial->value, self::Active->value, self::Archived->value],
            self::Trial->value => [self::Active->value, self::Suspended->value, self::Archived->value],
            self::Active->value => [self::Suspended->value, self::Archived->value],
            self::Suspended->value => [self::Active->value, self::Archived->value],
            self::Archived->value => [],
        ];
    }

    public function isFinal(): bool
    {
        return self::allowedTransitions()[$this->value] === [];
    }
}
