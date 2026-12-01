<?php

namespace App\Enums;

enum SyncStatus: string
{
    case Pending = 'PENDING';
    case Received = 'RECEIVED';
    case Processing = 'PROCESSING';
    case Processed = 'PROCESSED';
    case Partial = 'PARTIAL';
    case Conflict = 'CONFLICT';
    case Rejected = 'REJECTED';
    case Duplicate = 'DUPLICATE';
    case Failed = 'FAILED';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Pending->value => 'قيد الانتظار',
            self::Received->value => 'مستلم',
            self::Processing->value => 'قيد المعالجة',
            self::Processed->value => 'تمت المعالجة',
            self::Partial->value => 'جزئي',
            self::Conflict->value => 'تعارض',
            self::Rejected->value => 'مرفوض',
            self::Duplicate->value => 'مكرر',
            self::Failed->value => 'فاشل',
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
            self::Pending->value => 'warning',
            self::Received->value => 'info',
            self::Processing->value => 'info',
            self::Processed->value => 'success',
            self::Partial->value => 'warning',
            self::Conflict->value => 'danger',
            self::Rejected->value => 'danger',
            self::Duplicate->value => 'gray',
            self::Failed->value => 'danger',
        ];
    }

    public function color(): string
    {
        return self::colors()[$this->value] ?? 'gray';
    }
}
