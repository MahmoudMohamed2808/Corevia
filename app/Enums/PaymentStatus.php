<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Draft = 'DRAFT';
    case Posted = 'POSTED';
    case Void = 'VOID';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Draft->value => 'مسودة',
            self::Posted->value => 'مُرحَّل',
            self::Void->value => 'مُلغى',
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
            self::Posted->value => 'success',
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
            self::Draft->value => [self::Posted->value, self::Void->value],
            self::Posted->value => [],
            self::Void->value => [],
        ];
    }

    public function isFinal(): bool
    {
        return self::allowedTransitions()[$this->value] === [];
    }
}
