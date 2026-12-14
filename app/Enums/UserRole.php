<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Kepsek = 'kepsek';
    case Guru = 'guru';
    case Pembina = 'pembina';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin / Kurikulum',
            self::Kepsek => 'Kepala Sekolah',
            self::Guru => 'Guru',
            self::Pembina => 'Pembina Ekskul',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Admin => 'text-bg-primary',
            self::Kepsek => 'text-bg-success',
            self::Guru => 'text-bg-info',
            self::Pembina => 'text-bg-warning',
        };
    }

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::Admin => 'admin.dashboard',
            self::Kepsek => 'kepsek.dashboard',
            self::Guru => 'guru.dashboard',
            self::Pembina => 'guru.extracurricular-journals.index',
        };
    }
}
