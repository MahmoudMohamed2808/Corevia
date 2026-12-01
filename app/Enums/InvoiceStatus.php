<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case Draft = 'DRAFT';
    case Issued = 'ISSUED';
    case PartiallyPaid = 'PARTIALLY_PAID';
    case Paid = 'PAID';
    case Void = 'VOID';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Draft->value => 'مسودة',
            self::Issued->value => 'مُصدَرة',
            self::PartiallyPaid->value => 'مدفوعة جزئيًا',
            self::Paid->value => 'مدفوعة',
            self::Void->value => 'مُلغاة',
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
            self::Draft->value => 'gray',
            self::Issued->value => 'info',
            self::PartiallyPaid->value => 'warning',
            self::Paid->value => 'success',
            self::Void->value => 'danger',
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
            self::Draft->value => [self::Issued->value, self::Void->value],
            self::Issued->value => [self::PartiallyPaid->value, self::Paid->value, self::Void->value],
            self::PartiallyPaid->value => [self::Paid->value, self::Void->value],
            self::Paid->value => [],
            self::Void->value => [],
        ];
    }

    public function isFinal(): bool
    {
        return self::allowedTransitions()[$this->value] === [];
    }
}
