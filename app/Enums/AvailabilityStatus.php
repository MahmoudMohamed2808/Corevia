<?php

namespace App\Enums;

enum AvailabilityStatus: string
{
    case Available = 'AVAILABLE';
    case Busy = 'BUSY';
    case Unavailable = 'UNAVAILABLE';
    case OnLeave = 'ON_LEAVE';
    case Suspended = 'SUSPENDED';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Available->value => 'متاح',
            self::Busy->value => 'مشغول',
            self::Unavailable->value => 'غير متاح',
            self::OnLeave->value => 'في إجازة',
            self::Suspended->value => 'موقوف',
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
            self::Available->value => 'success',
            self::Busy->value => 'warning',
            self::Unavailable->value => 'gray',
            self::OnLeave->value => 'info',
            self::Suspended->value => 'danger',
        ];
    }

    public function color(): string
    {
        return self::colors()[$this->value] ?? 'gray';
    }
}
