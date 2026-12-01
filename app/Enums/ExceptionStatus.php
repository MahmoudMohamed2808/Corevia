<?php

namespace App\Enums;

enum ExceptionStatus: string
{
    case Open = 'OPEN';
    case InReview = 'IN_REVIEW';
    case Resolved = 'RESOLVED';
    case Waived = 'WAIVED';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Open->value => 'مفتوح',
            self::InReview->value => 'قيد المراجعة',
            self::Resolved->value => 'تم الحل',
            self::Waived->value => 'مُسقَط',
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
            self::Open->value => 'danger',
            self::InReview->value => 'warning',
            self::Resolved->value => 'success',
            self::Waived->value => 'gray',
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
            self::Open->value => [self::InReview->value, self::Resolved->value, self::Waived->value],
            self::InReview->value => [self::Resolved->value, self::Waived->value],
            self::Resolved->value => [],
            self::Waived->value => [],
        ];
    }

    public function isFinal(): bool
    {
        return self::allowedTransitions()[$this->value] === [];
    }
}
