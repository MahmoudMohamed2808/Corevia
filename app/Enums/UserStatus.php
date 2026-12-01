<?php

namespace App\Enums;

enum UserStatus: string
{
    case Active = 'ACTIVE';
    case Inactive = 'INACTIVE';
    case Locked = 'LOCKED';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Active->value => 'نشط',
            self::Inactive->value => 'غير نشط',
            self::Locked->value => 'مقفل',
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
            self::Locked->value => 'danger',
        ];
    }

    public function color(): string
    {
        return self::colors()[$this->value] ?? 'gray';
    }
}
