<?php

namespace App\Enums;

enum DeviceStatus: string
{
    case Active = 'ACTIVE';
    case Revoked = 'REVOKED';
    case Blocked = 'BLOCKED';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Active->value => 'نشط',
            self::Revoked->value => 'مُلغى',
            self::Blocked->value => 'محظور',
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
            self::Revoked->value => 'gray',
            self::Blocked->value => 'danger',
        ];
    }

    public function color(): string
    {
        return self::colors()[$this->value] ?? 'gray';
    }
}
