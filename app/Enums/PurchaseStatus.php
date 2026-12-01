<?php

namespace App\Enums;

enum PurchaseStatus: string
{
    case Draft = 'DRAFT';
    case Submitted = 'SUBMITTED';
    case Approved = 'APPROVED';
    case Rejected = 'REJECTED';
    case Converted = 'CONVERTED';
    case Sent = 'SENT';
    case PartiallyReceived = 'PARTIALLY_RECEIVED';
    case Received = 'RECEIVED';
    case Cancelled = 'CANCELLED';
    case Closed = 'CLOSED';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Draft->value => 'مسودة',
            self::Submitted->value => 'مُقدَّم',
            self::Approved->value => 'موافق عليه',
            self::Rejected->value => 'مرفوض',
            self::Converted->value => 'تم التحويل',
            self::Sent->value => 'مُرسَل',
            self::PartiallyReceived->value => 'مستلم جزئيًا',
            self::Received->value => 'مستلم',
            self::Cancelled->value => 'ملغي',
            self::Closed->value => 'مغلق',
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
            self::Submitted->value => 'warning',
            self::Approved->value => 'success',
            self::Rejected->value => 'danger',
            self::Converted->value => 'primary',
            self::Sent->value => 'info',
            self::PartiallyReceived->value => 'warning',
            self::Received->value => 'success',
            self::Cancelled->value => 'danger',
            self::Closed->value => 'success',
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
            self::Draft->value => [self::Submitted->value, self::Approved->value, self::Sent->value, self::Cancelled->value],
            self::Submitted->value => [self::Approved->value, self::Rejected->value, self::Cancelled->value],
            self::Approved->value => [self::Converted->value, self::Sent->value, self::Cancelled->value],
            self::Rejected->value => [],
            self::Converted->value => [],
            self::Sent->value => [self::PartiallyReceived->value, self::Received->value, self::Cancelled->value],
            self::PartiallyReceived->value => [self::Received->value, self::Cancelled->value],
            self::Received->value => [self::Closed->value],
            self::Cancelled->value => [],
            self::Closed->value => [],
        ];
    }

    public function isFinal(): bool
    {
        return self::allowedTransitions()[$this->value] === [];
    }
}
