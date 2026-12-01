<?php

namespace App\Enums;

enum ProficiencyLevel: string
{
    case Beginner = 'BEGINNER';
    case Intermediate = 'INTERMEDIATE';
    case Advanced = 'ADVANCED';
    case Expert = 'EXPERT';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Beginner->value => 'مبتدئ',
            self::Intermediate->value => 'متوسط',
            self::Advanced->value => 'متقدم',
            self::Expert->value => 'خبير',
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
            self::Beginner->value => 'gray',
            self::Intermediate->value => 'info',
            self::Advanced->value => 'primary',
            self::Expert->value => 'success',
        ];
    }

    public function color(): string
    {
        return self::colors()[$this->value] ?? 'gray';
    }
}
