<?php

namespace App\Enums;

enum VisitStatus: string
{
    case Scheduled = 'SCHEDULED';
    case EnRoute = 'EN_ROUTE';
    case OnSite = 'ON_SITE';
    case Completed = 'COMPLETED';
    case Cancelled = 'CANCELLED';
    case NoShow = 'NO_SHOW';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Scheduled->value => 'مجدول',
            self::EnRoute->value => 'في الطريق',
            self::OnSite->value => 'في الموقع',
            self::Completed->value => 'مكتملة',
            self::Cancelled->value => 'ملغية',
            self::NoShow->value => 'عدم حضور',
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
            self::Scheduled->value => 'info',
            self::EnRoute->value => 'primary',
            self::OnSite->value => 'warning',
            self::Completed->value => 'success',
            self::Cancelled->value => 'danger',
            self::NoShow->value => 'danger',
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
            self::Scheduled->value => [self::EnRoute->value, self::OnSite->value, self::Cancelled->value, self::NoShow->value],
            self::EnRoute->value => [self::OnSite->value, self::Cancelled->value, self::NoShow->value],
            self::OnSite->value => [self::Completed->value, self::Cancelled->value],
            self::Completed->value => [],
            self::Cancelled->value => [],
            self::NoShow->value => [],
        ];
    }

    public function isFinal(): bool
    {
        return self::allowedTransitions()[$this->value] === [];
    }
}
