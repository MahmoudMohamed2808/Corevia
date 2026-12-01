<?php

namespace App\Enums;

enum NotificationChannel: string
{
    case Email = 'EMAIL';
    case Sms = 'SMS';
    case Whatsapp = 'WHATSAPP';
    case Push = 'PUSH';
    case InApp = 'IN_APP';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Email->value => 'بريد إلكتروني',
            self::Sms->value => 'رسالة نصية',
            self::Whatsapp->value => 'واتساب',
            self::Push->value => 'إشعار فوري',
            self::InApp->value => 'داخل التطبيق',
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
            self::Email->value => 'info',
            self::Sms->value => 'primary',
            self::Whatsapp->value => 'success',
            self::Push->value => 'warning',
            self::InApp->value => 'gray',
        ];
    }

    public function color(): string
    {
        return self::colors()[$this->value] ?? 'gray';
    }
}
