<?php

namespace App\Enums;

enum DeliveryStatus: string
{
    case Queued = 'QUEUED';
    case Sent = 'SENT';
    case Delivered = 'DELIVERED';
    case Failed = 'FAILED';
    case Cancelled = 'CANCELLED';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Queued->value => 'في الطابور',
            self::Sent->value => 'مُرسَل',
            self::Delivered->value => 'تم التسليم',
            self::Failed->value => 'فاشل',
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
            self::Queued->value => 'gray',
            self::Sent->value => 'info',
            self::Delivered->value => 'success',
            self::Failed->value => 'danger',
            self::Cancelled->value => 'gray',
        ];
    }

    public function color(): string
    {
        return self::colors()[$this->value] ?? 'gray';
    }
}
