<?php

namespace App\Imports;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Extracurricular;
use App\Models\ExtracurricularMember;
use App\Models\Student;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ExtracurricularMembersImport implements SkipsEmptyRows, ToCollection, WithHeadingRow
{
    public int $addedCount = 0;

    public int $updatedCount = 0;

    public int $skippedCount = 0;

    /**
     * @var list<string>
     */
    public array $notFoundSamples = [];

    public function __construct(
        private readonly ?Extracurricular $fixedExtracurricular = null,
        private readonly ?int $academicYearId = null,
    ) {}

    public function collection(Collection $rows): void
    {
        $yearId = $this->fixedExtracurricular?->academic_year_id
            ?? $this->academicYearId
            ?? AcademicYear::active()?->id;

        if (! $yearId) {
            $this->skippedCount += $rows->count();

            return;
        }

        $classroomIds = Classroom::query()
            ->where('academic_year_id', $yearId)
            ->pluck('id')
            ->all();

        /** @var array<string, Student> $studentsByNisn */
        $studentsByNisn = [];
        /** @var array<string, list<Student>> $studentsByName */
        $studentsByName = [];

        $students = Student::query()
            ->whereIn('classroom_id', $classroomIds)
            ->get();

        foreach ($students as $student) {
            /** @var Student $student */
            $nisnKey = strtolower(trim((string) $student->nisn));
            if ($nisnKey !== '') {
                $studentsByNisn[$nisnKey] = $student;
            }
            $nameKey = strtolower(trim((string) $student->name));
            if ($nameKey !== '') {
                $studentsByName[$nameKey][] = $student;
            }
        }

        /** @var array<string, Extracurricular> $ekskulLookup */
        $ekskulLookup = [];
        if ($this->fixedExtracurricular === null) {
            $allEkskul = Extracurricular::query()
                ->where('academic_year_id', $yearId)
                ->get();

            foreach ($allEkskul as $ekskul) {
                /** @var Extracurricular $ekskul */
                $ekskulLookup[strtolower(trim($ekskul->code))] = $ekskul;
                $ekskulLookup[strtolower(trim($ekskul->name))] = $ekskul;
            }
        }

        foreach ($rows as $row) {
            $rawNisn = trim((string) ($row['nisn'] ?? ''));
            $rawName = trim((string) ($row['nama_siswa'] ?? $row['nama'] ?? $row['name'] ?? ''));
            $rawRole = trim((string) ($row['jabatan'] ?? $row['peran'] ?? $row['role'] ?? $row['role_title'] ?? ''));
            $roleTitle = $rawRole !== '' ? mb_substr($rawRole, 0, 50) : 'Anggota';

            $student = null;
            if ($rawNisn !== '' && isset($studentsByNisn[strtolower($rawNisn)])) {
                $student = $studentsByNisn[strtolower($rawNisn)];
            } elseif ($rawName !== '' && isset($studentsByName[strtolower($rawName)]) && count($studentsByName[strtolower($rawName)]) === 1) {
                $student = $studentsByName[strtolower($rawName)][0];
            }

            if (! $student) {
                $this->skippedCount++;
                $label = $rawNisn !== '' ? $rawNisn : ($rawName !== '' ? $rawName : '(kosong)');
                if (count($this->notFoundSamples) < 5) {
                    $this->notFoundSamples[] = "Siswa '{$label}' tidak ditemukan";
                }

                continue;
            }

            /** @var list<Extracurricular> $targets */
            $targets = [];
            if ($this->fixedExtracurricular !== null) {
                $targets[] = $this->fixedExtracurricular;
            } else {
                $rawEkskul = trim((string) (
                    $row['ekskul']
                    ?? $row['kode_ekskul']
                    ?? $row['ekstrakurikuler']
                    ?? $row['kode']
                    ?? ''
                ));

                if ($rawEkskul === '') {
                    $this->skippedCount++;

                    continue;
                }

                $tokens = preg_split('/[,;|]+/', $rawEkskul) ?: [];
                foreach ($tokens as $token) {
                    $key = strtolower(trim($token));
                    if ($key !== '' && isset($ekskulLookup[$key])) {
                        $targets[] = $ekskulLookup[$key];
                    } elseif ($key !== '' && count($this->notFoundSamples) < 5) {
                        $this->notFoundSamples[] = "Ekskul '".trim($token)."' tidak ditemukan";
                    }
                }
            }

            if ($targets === []) {
                $this->skippedCount++;

                continue;
            }

            foreach ($targets as $ekskul) {
                $existing = ExtracurricularMember::query()
                    ->where('extracurricular_id', $ekskul->id)
                    ->where('student_id', $student->id)
                    ->first();

                if ($existing) {
                    $existing->update([
                        'role_title' => $rawRole !== '' ? $roleTitle : $existing->role_title,
                        'is_active' => true,
                    ]);
                    $this->updatedCount++;
                } else {
                    ExtracurricularMember::query()->create([
                        'extracurricular_id' => $ekskul->id,
                        'student_id' => $student->id,
                        'role_title' => $roleTitle,
                        'joined_at' => now()->toDateString(),
                        'is_active' => true,
                    ]);
                    $this->addedCount++;
                }
            }
        }
    }
}
