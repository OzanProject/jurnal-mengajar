<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Sakit = 'S';
    case Izin = 'I';
    case Alpa = 'A';

    public function label(): string
    {
        return match ($this) {
            self::Sakit => 'Sakit',
            self::Izin => 'Izin',
            self::Alpa => 'Alpa',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Sakit => 'text-bg-info',
            self::Izin => 'text-bg-warning',
            self::Alpa => 'text-bg-danger',
        };
    }
}
