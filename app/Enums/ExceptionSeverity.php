<?php

namespace App\Enums;

enum ExceptionSeverity: string
{
    case Info = 'INFO';
    case Warning = 'WARNING';
    case Critical = 'CRITICAL';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Info->value => 'معلومة',
            self::Warning->value => 'تحذير',
            self::Critical->value => 'حرج',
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
            self::Info->value => 'info',
            self::Warning->value => 'warning',
            self::Critical->value => 'danger',
        ];
    }

    public function color(): string
    {
        return self::colors()[$this->value] ?? 'gray';
    }
}
