<?php

namespace App\Enums;

enum EmployeeStatus: string
{
    case Active = 'ACTIVE';
    case Inactive = 'INACTIVE';
    case Suspended = 'SUSPENDED';
    case Terminated = 'TERMINATED';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Active->value => 'نشط',
            self::Inactive->value => 'غير نشط',
            self::Suspended->value => 'موقوف',
            self::Terminated->value => 'منتهي الخدمة',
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
            self::Active->value => 'success',
            self::Inactive->value => 'gray',
            self::Suspended->value => 'warning',
            self::Terminated->value => 'danger',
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
            self::Active->value => [self::Inactive->value, self::Suspended->value, self::Terminated->value],
            self::Inactive->value => [self::Active->value, self::Terminated->value],
            self::Suspended->value => [self::Active->value, self::Terminated->value],
            self::Terminated->value => [],
        ];
    }

    public function isFinal(): bool
    {
        return self::allowedTransitions()[$this->value] === [];
    }
}
