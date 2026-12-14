<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class TeacherComplianceExport implements FromCollection, ShouldAutoSize, WithHeadings, WithTitle
{
    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    public function __construct(private readonly Collection $rows) {}

    public function title(): string
    {
        return 'Rekap Kepatuhan Guru';
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'No',
            'NIP / NUPTK',
            'Nama Guru',
            'Beban Jadwal Seharusnya',
            'Jurnal Terisi',
            'Terverifikasi (ACC)',
            'Deviasi',
            'Kepatuhan (%)',
            'Jumlah Terlambat',
        ];
    }

    public function collection(): Collection
    {
        return $this->rows->values()->map(function (array $row, int $index): array {
            return [
                $index + 1,
                $row['teacher']->nip ?? '-',
                $row['teacher']->name,
                $row['expected'],
                $row['filled'],
                $row['verified'],
                $row['deviation'],
                $row['percentage'].'%',
                $row['late_count'],
            ];
        });
    }
}
