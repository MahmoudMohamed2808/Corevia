<?php

namespace App\Enums;

enum DocumentType: string
{
    case Invoice = 'INVOICE';
    case CreditNote = 'CREDIT_NOTE';
    case DebitNote = 'DEBIT_NOTE';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Invoice->value => 'فاتورة',
            self::CreditNote->value => 'إشعار دائن',
            self::DebitNote->value => 'إشعار مدين',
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
            self::Invoice->value => 'primary',
            self::CreditNote->value => 'info',
            self::DebitNote->value => 'warning',
        ];
    }

    public function color(): string
    {
        return self::colors()[$this->value] ?? 'gray';
    }
}
