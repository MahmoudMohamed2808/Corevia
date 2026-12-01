<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Requested = 'REQUESTED';
    case Approved = 'APPROVED';
    case Confirmed = 'CONFIRMED';
    case Rescheduled = 'RESCHEDULED';
    case Cancelled = 'CANCELLED';
    case NoShow = 'NO_SHOW';
    case Converted = 'CONVERTED';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Requested->value => 'مطلوب',
            self::Approved->value => 'موافق عليه',
            self::Confirmed->value => 'مؤكد',
            self::Rescheduled->value => 'تمت إعادة الجدولة',
            self::Cancelled->value => 'ملغي',
            self::NoShow->value => 'عدم حضور',
            self::Converted->value => 'تم التحويل',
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
            self::Requested->value => 'warning',
            self::Approved->value => 'info',
            self::Confirmed->value => 'success',
            self::Rescheduled->value => 'info',
            self::Cancelled->value => 'danger',
            self::NoShow->value => 'danger',
            self::Converted->value => 'primary',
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
            self::Requested->value => [self::Approved->value, self::Confirmed->value, self::Rescheduled->value, self::Cancelled->value, self::NoShow->value],
            self::Approved->value => [self::Confirmed->value, self::Rescheduled->value, self::Cancelled->value, self::NoShow->value],
            self::Confirmed->value => [self::Rescheduled->value, self::Converted->value, self::Cancelled->value, self::NoShow->value],
            self::Rescheduled->value => [self::Approved->value, self::Confirmed->value, self::Cancelled->value, self::NoShow->value],
            self::Cancelled->value => [],
            self::NoShow->value => [],
            self::Converted->value => [],
        ];
    }

    public function isFinal(): bool
    {
        return self::allowedTransitions()[$this->value] === [];
    }
}
