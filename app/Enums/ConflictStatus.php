<?php

namespace App\Enums;

enum ConflictStatus: string
{
    case Open = 'OPEN';
    case Resolved = 'RESOLVED';
    case Ignored = 'IGNORED';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Open->value => 'مفتوح',
            self::Resolved->value => 'تم الحل',
            self::Ignored->value => 'متجاهل',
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
            self::Resolved->value => 'success',
            self::Ignored->value => 'gray',
        ];
    }

    public function color(): string
    {
        return self::colors()[$this->value] ?? 'gray';
    }
}
