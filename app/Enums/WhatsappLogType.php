<?php

namespace App\Enums;

enum WhatsappLogType: string
{
    case Reminder = 'reminder';
    case DailyDigest = 'daily_digest';
    case Revision = 'revision';
    case AlpaAlert = 'alpa_alert';

    public function label(): string
    {
        return match ($this) {
            self::Reminder => 'Pengingat Guru',
            self::DailyDigest => 'Ringkasan Kepsek',
            self::Revision => 'Revisi Jurnal',
            self::AlpaAlert => 'Peringatan Alpa',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Reminder => 'text-bg-primary',
            self::DailyDigest => 'text-bg-info',
            self::Revision => 'text-bg-warning',
            self::AlpaAlert => 'text-bg-danger',
        };
    }
}
