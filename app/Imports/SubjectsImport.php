<?php

namespace App\Imports;

use App\Models\Subject;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class SubjectsImport implements SkipsEmptyRows, ToCollection, WithHeadingRow
{
    public int $importedCount = 0;

    public int $createdCount = 0;

    public int $updatedCount = 0;

    public int $skippedCount = 0;

    public function collection(Collection $rows): void
    {
        foreach ($rows as $row) {
            $rawCode = trim((string) (
                $row['kode']
                ?? $row['kode_mapel']
                ?? $row['kd']
                ?? $row['code']
                ?? ''
            ));

            $rawName = trim((string) (
                $row['nama']
                ?? $row['nama_mapel']
                ?? $row['nama_mata_pelajaran']
                ?? $row['mata_pelajaran']
                ?? $row['name']
                ?? ''
            ));

            if ($rawCode === '' || $rawName === '') {
                $this->skippedCount++;

                continue;
            }

            $code = mb_substr(strtoupper($rawCode), 0, 20);
            $name = mb_substr($rawName, 0, 100);

            $existing = Subject::query()
                ->whereRaw('LOWER(code) = ?', [strtolower($code)])
                ->first();

            if ($existing) {
                $existing->update([
                    'code' => $code,
                    'name' => $name,
                ]);
                $this->updatedCount++;
            } else {
                Subject::query()->create([
                    'code' => $code,
                    'name' => $name,
                ]);
                $this->createdCount++;
            }

            $this->importedCount++;
        }
    }
}
