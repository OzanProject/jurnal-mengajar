<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class StudentAttendanceExport implements FromCollection, ShouldAutoSize, WithHeadings, WithTitle
{
    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    public function __construct(private readonly Collection $rows) {}

    public function title(): string
    {
        return 'Rekap Ketidakhadiran Siswa';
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
            'Kelas',
            'Mata Pelajaran',
            'Sakit (S)',
            'Izin (I)',
            'Alpa (A)',
            'Total Tidak Hadir',
        ];
    }

    public function collection(): Collection
    {
        return $this->rows->values()->map(function (array $row, int $index): array {
            return [
                $index + 1,
                $row['nisn'],
                $row['student_name'],
                $row['classroom_name'],
                $row['subject_name'],
                $row['sakit'],
                $row['izin'],
                $row['alpa'],
                $row['total'],
            ];
        });
    }
}
