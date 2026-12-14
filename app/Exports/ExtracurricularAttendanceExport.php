<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class ExtracurricularAttendanceExport implements FromCollection, ShouldAutoSize, WithHeadings, WithTitle
{
    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    public function __construct(
        private readonly Collection $rows,
        private readonly string $sheetTitle = 'Rekap Ekstrakurikuler',
    ) {}

    public function title(): string
    {
        return mb_substr($this->sheetTitle, 0, 31);
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'No',
            'NISN',
            'Nama Siswa',
            'L/P',
            'Kelas',
            'Jabatan / Peran',
            'Hadir (H)',
            'Sakit (S)',
            'Izin (I)',
            'Alpa (A)',
            'Kehadiran (%)',
            'Rekomendasi Predikat Rapor',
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
                $row['role_title'],
                $row['hadir'],
                $row['sakit'],
                $row['izin'],
                $row['alpa'],
                $row['percentage'].'%',
                $row['predicate'],
            ];
        });
    }
}
