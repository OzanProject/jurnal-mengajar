<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class FrequentTruantsExport implements FromCollection, ShouldAutoSize, WithHeadings, WithTitle
{
    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    public function __construct(private readonly Collection $rows) {}

    public function title(): string
    {
        return 'Siswa Sering Bolos (Alpa)';
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Peringkat',
            'NISN',
            'Nama Siswa',
            'L/P',
            'Kelas',
            'Wali Kelas',
            'No. WA Orang Tua',
            'Alpa (Sesi)',
            'Alpa (Hari)',
            'Sakit (S)',
            'Izin (I)',
            'Mapel Sering Dibolos',
            'Terakhir Alpa',
            'Kategori Risiko',
        ];
    }

    public function collection(): Collection
    {
        return $this->rows->values()->map(function (array $row, int $index): array {
            return [
                $index + 1,
                $row['nisn'],
                $row['student_name'],
                $row['gender'],
                $row['classroom_name'],
                $row['homeroom_teacher_name'],
                $row['parent_phone'] ?? '-',
                $row['alpa_sessions'],
                $row['alpa_days'],
                $row['sakit'],
                $row['izin'],
                $row['subjects_skipped'],
                $row['last_alpa_date'] ?? '-',
                $row['risk_level'],
            ];
        });
    }
}
