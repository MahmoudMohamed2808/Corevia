<?php

namespace App\Enums;

enum JournalStatus: string
{
    case Draft = 'DRAFT';
    case Posted = 'POSTED';
    case Reversed = 'REVERSED';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Draft->value => 'مسودة',
            self::Posted->value => 'مُرحَّل',
            self::Reversed->value => 'مُعكوس',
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
            self::Reversed->value => 'warning',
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
            self::Draft->value => [self::Posted->value],
            self::Posted->value => [self::Reversed->value],
            self::Reversed->value => [],
        ];
    }

    public function isFinal(): bool
    {
        return self::allowedTransitions()[$this->value] === [];
    }
}
