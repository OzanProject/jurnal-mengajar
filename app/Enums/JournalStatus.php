<?php

namespace App\Enums;

enum JournalStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Verified = 'verified';
    case Revision = 'revision';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Submitted => 'Menunggu Verifikasi',
            self::Verified => 'Terverifikasi (ACC)',
            self::Revision => 'Perlu Revisi',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'text-bg-secondary',
            self::Submitted => 'text-bg-warning',
            self::Verified => 'text-bg-success',
            self::Revision => 'text-bg-danger',
        };
    }

    public function isEditableByTeacher(): bool
    {
        return in_array($this, [self::Draft, self::Revision], true);
    }
}
