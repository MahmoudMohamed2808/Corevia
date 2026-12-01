<?php

namespace App\Enums;

enum ValidationStatus: string
{
    case Pending = 'PENDING';
    case Validated = 'VALIDATED';
    case Accepted = 'ACCEPTED';
    case RequiresReview = 'REQUIRES_REVIEW';
    case Rejected = 'REJECTED';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Pending->value => 'قيد الانتظار',
            self::Validated->value => 'تم التحقق',
            self::Accepted->value => 'مقبول',
            self::RequiresReview->value => 'يتطلب مراجعة',
            self::Rejected->value => 'مرفوض',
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
            self::Validated->value => 'success',
            self::Accepted->value => 'success',
            self::RequiresReview->value => 'info',
            self::Rejected->value => 'danger',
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
            self::Pending->value => [self::Validated->value, self::Accepted->value, self::RequiresReview->value, self::Rejected->value],
            self::RequiresReview->value => [self::Validated->value, self::Accepted->value, self::Rejected->value],
            self::Validated->value => [],
            self::Accepted->value => [],
            self::Rejected->value => [],
        ];
    }

    public function isFinal(): bool
    {
        return self::allowedTransitions()[$this->value] === [];
    }
}
