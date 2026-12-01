<?php

namespace App\Enums;

enum AttendanceEventType: string
{
    case CheckIn = 'CHECK_IN';
    case CheckOut = 'CHECK_OUT';
    case BreakStart = 'BREAK_START';
    case BreakEnd = 'BREAK_END';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::CheckIn->value => 'تسجيل حضور',
            self::CheckOut->value => 'تسجيل انصراف',
            self::BreakStart->value => 'بداية استراحة',
            self::BreakEnd->value => 'نهاية استراحة',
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
            self::CheckIn->value => 'success',
            self::CheckOut->value => 'info',
            self::BreakStart->value => 'warning',
            self::BreakEnd->value => 'primary',
        ];
    }

    public function color(): string
    {
        return self::colors()[$this->value] ?? 'gray';
    }
}
