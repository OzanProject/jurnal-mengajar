<?php

namespace App\Enums;

enum ExtracurricularCategory: string
{
    case Wajib = 'wajib';
    case Pilihan = 'pilihan';

    public function label(): string
    {
        return match ($this) {
            self::Wajib => 'Wajib',
            self::Pilihan => 'Pilihan',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Wajib => 'text-bg-primary',
            self::Pilihan => 'text-bg-info',
        };
    }
}
