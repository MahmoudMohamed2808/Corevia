<?php

namespace App\Enums;

enum EtaStatus: string
{
    case NotSubmitted = 'NOT_SUBMITTED';
    case Pending = 'PENDING';
    case Submitted = 'SUBMITTED';
    case Accepted = 'ACCEPTED';
    case Rejected = 'REJECTED';
    case Failed = 'FAILED';
    case Invalid = 'INVALID';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::NotSubmitted->value => 'لم يُرسل',
            self::Pending->value => 'قيد الانتظار',
            self::Submitted->value => 'مُرسَل',
            self::Accepted->value => 'مقبول',
            self::Rejected->value => 'مرفوض',
            self::Failed->value => 'فاشل',
            self::Invalid->value => 'غير صالح',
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
            self::NotSubmitted->value => 'gray',
            self::Pending->value => 'warning',
            self::Submitted->value => 'info',
            self::Accepted->value => 'success',
            self::Rejected->value => 'danger',
            self::Failed->value => 'danger',
            self::Invalid->value => 'danger',
        ];
    }

    public function color(): string
    {
        return self::colors()[$this->value] ?? 'gray';
    }
}
