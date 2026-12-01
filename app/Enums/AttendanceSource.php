<?php

namespace App\Enums;

enum AttendanceSource: string
{
    case Online = 'ONLINE';
    case Offline = 'OFFLINE';
    case Manual = 'MANUAL';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Online->value => 'متصل',
            self::Offline->value => 'غير متصل',
            self::Manual->value => 'يدوي',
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
            self::Online->value => 'success',
            self::Offline->value => 'warning',
            self::Manual->value => 'info',
        ];
    }

    public function color(): string
    {
        return self::colors()[$this->value] ?? 'gray';
    }
}
