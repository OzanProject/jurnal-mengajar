<?php

namespace App\Enums;

enum WhatsappLogStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Antrean (Pending)',
            self::Sent => 'Terkirim',
            self::Failed => 'Gagal',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'text-bg-secondary',
            self::Sent => 'text-bg-success',
            self::Failed => 'text-bg-danger',
        };
    }
}
