<?php

namespace App\Enums;

enum SchoolLevel: string
{
    // Kemendikdasmen — PAUD & Pendidikan Dasar/Menengah
    case Paud = 'PAUD';
    case Tk = 'TK';
    case Sd = 'SD';
    case Smp = 'SMP';
    case Sma = 'SMA';
    case Smk = 'SMK';

    // Kemendikdasmen — Pendidikan Khusus & Kesetaraan
    case Slb = 'SLB';
    case Pkbm = 'PKBM';
    case Spk = 'SPK';

    // Kementerian Agama (Kemenag) — Madrasah & Pendidikan Keagamaan
    case Ra = 'RA';
    case Mi = 'MI';
    case Mts = 'MTs';
    case Ma = 'MA';
    case Mak = 'MAK';
    case Pesantren = 'Pesantren';
    case Sdtk = 'SDTK';
    case Widyalaya = 'Widyalaya';
    case Dhammasekha = 'Dhammasekha';

    // Kustom / Lainnya
    case Lainnya = 'LAINNYA';

    public function shortLabel(): string
    {
        return match ($this) {
            self::Paud => 'PAUD / KB / TPA',
            self::Tk => 'TK',
            self::Sd => 'SD',
            self::Smp => 'SMP',
            self::Sma => 'SMA',
            self::Smk => 'SMK',
            self::Slb => 'SLB',
            self::Pkbm => 'PKBM / SKB',
            self::Spk => 'SPK',
            self::Ra => 'RA',
            self::Mi => 'MI',
            self::Mts => 'MTs',
            self::Ma => 'MA',
            self::Mak => 'MAK',
            self::Pesantren => 'Pesantren / PDF',
            self::Sdtk => 'SDTK / SMPTK / SMTK',
            self::Widyalaya => 'Widyalaya',
            self::Dhammasekha => 'Dhammasekha',
            self::Lainnya => 'Lainnya',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Paud => 'PAUD / KB / TPA (Pendidikan Anak Usia Dini)',
            self::Tk => 'TK (Taman Kanak-Kanak)',
            self::Sd => 'SD (Sekolah Dasar)',
            self::Smp => 'SMP (Sekolah Menengah Pertama)',
            self::Sma => 'SMA (Sekolah Menengah Atas)',
            self::Smk => 'SMK (Sekolah Menengah Kejuruan)',
            self::Slb => 'SLB (Sekolah Luar Biasa — SDLB/SMPLB/SMALB)',
            self::Pkbm => 'PKBM / SKB (Pendidikan Kesetaraan Paket A/B/C)',
            self::Spk => 'SPK (Satuan Pendidikan Kerjasama)',
            self::Ra => 'RA (Raudhatul Athfal)',
            self::Mi => 'MI (Madrasah Ibtidaiyah)',
            self::Mts => 'MTs (Madrasah Tsanawiyah)',
            self::Ma => 'MA (Madrasah Aliyah)',
            self::Mak => 'MAK (Madrasah Aliyah Kejuruan)',
            self::Pesantren => 'Pondok Pesantren / PDF / Muadalah',
            self::Sdtk => 'SDTK / SMPTK / SMTK (Keagamaan Kristen)',
            self::Widyalaya => 'Widyalaya (Keagamaan Hindu)',
            self::Dhammasekha => 'Dhammasekha (Keagamaan Buddha)',
            self::Lainnya => 'Lainnya (Isi Jenjang Kustom...)',
        };
    }

    public function ministry(): string
    {
        return match ($this) {
            self::Paud, self::Tk, self::Sd, self::Smp, self::Sma, self::Smk, self::Slb, self::Pkbm, self::Spk => 'Kemendikdasmen',
            self::Ra, self::Mi, self::Mts, self::Ma, self::Mak, self::Pesantren, self::Sdtk, self::Widyalaya, self::Dhammasekha => 'Kemenag',
            self::Lainnya => 'Kustom',
        };
    }

    /**
     * Group official Indonesian school levels for clean <optgroup> rendering.
     *
     * @return array<string, list<self>>
     */
    public static function groupedCases(): array
    {
        return [
            'Kemendikdasmen — PAUD & Dikdasmen' => [
                self::Paud,
                self::Tk,
                self::Sd,
                self::Smp,
                self::Sma,
                self::Smk,
            ],
            'Kemendikdasmen — Pendidikan Khusus & Kesetaraan' => [
                self::Slb,
                self::Pkbm,
                self::Spk,
            ],
            'Kementerian Agama (Kemenag) — Madrasah & Keagamaan' => [
                self::Ra,
                self::Mi,
                self::Mts,
                self::Ma,
                self::Mak,
                self::Pesantren,
                self::Sdtk,
                self::Widyalaya,
                self::Dhammasekha,
            ],
            'Lainnya (Kustom)' => [
                self::Lainnya,
            ],
        ];
    }
}
