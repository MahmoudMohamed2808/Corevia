<?php

namespace App\Enums;

enum BookingMode: string
{
    case Approval = 'APPROVAL';
    case Direct = 'DIRECT';
    case Both = 'BOTH';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Approval->value => 'بالموافقة',
            self::Direct->value => 'مباشر',
            self::Both->value => 'كلاهما',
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
            self::Approval->value => 'warning',
            self::Direct->value => 'success',
            self::Both->value => 'info',
        ];
    }

    public function color(): string
    {
        return self::colors()[$this->value] ?? 'gray';
    }
}
