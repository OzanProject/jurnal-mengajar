<?php

namespace App\Imports;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Student;
use App\Support\PhoneNormalizer;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class StudentsImport implements SkipsEmptyRows, ToCollection, WithHeadingRow
{
    public int $importedCount = 0;

    public int $skippedCount = 0;

    public int $createdClassroomsCount = 0;

    public function __construct(
        private readonly ?int $defaultClassroomId = null,
        private readonly ?int $academicYearId = null,
    ) {}

    public function collection(Collection $rows): void
    {
        $academicYearId = $this->academicYearId
            ?? AcademicYear::active()?->id
            ?? AcademicYear::query()->latest('id')->value('id');

        /** @var array<string, Classroom> $classroomCache */
        $classroomCache = [];
        $existingClassrooms = Classroom::query()
            ->when($academicYearId, fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->get();

        foreach ($existingClassrooms as $classroom) {
            /** @var Classroom $classroom */
            $classroomCache[strtolower(trim($classroom->name))] = $classroom;
        }

        foreach ($rows as $row) {
            $nisn = trim((string) ($row['nisn'] ?? ''));
            $name = trim((string) ($row['nama'] ?? $row['name'] ?? ''));

            if ($nisn === '' || $name === '') {
                $this->skippedCount++;

                continue;
            }

            $rawClassroomName = trim((string) ($row['kelas'] ?? $row['classroom'] ?? ''));
            $normalizedClassroomKey = strtolower($rawClassroomName);
            $classroomId = null;

            if ($normalizedClassroomKey !== '') {
                if (isset($classroomCache[$normalizedClassroomKey])) {
                    $classroomId = $classroomCache[$normalizedClassroomKey]->id;
                } elseif ($academicYearId) {
                    $explicitGrade = trim((string) ($row['tingkat'] ?? $row['grade_level'] ?? ''));
                    $gradeLevel = $explicitGrade !== ''
                        ? Str::limit($explicitGrade, 10, '')
                        : $this->inferGradeLevel($rawClassroomName);

                    $newClassroom = Classroom::query()->create([
                        'academic_year_id' => $academicYearId,
                        'name' => Str::limit($rawClassroomName, 50, ''),
                        'grade_level' => $gradeLevel,
                        'homeroom_teacher_id' => null,
                    ]);

                    $classroomCache[$normalizedClassroomKey] = $newClassroom;
                    $classroomId = $newClassroom->id;
                    $this->createdClassroomsCount++;
                }
            } else {
                $classroomId = $this->defaultClassroomId;
            }

            if (! $classroomId) {
                $this->skippedCount++;

                continue;
            }

            $genderRaw = strtoupper(trim((string) ($row['jk'] ?? $row['jenis_kelamin'] ?? $row['gender'] ?? 'L')));
            $gender = in_array($genderRaw, ['L', 'P'], true) ? $genderRaw : 'L';

            Student::query()->updateOrCreate(
                ['nisn' => $nisn],
                [
                    'classroom_id' => $classroomId,
                    'name' => $name,
                    'gender' => $gender,
                    'parent_phone' => PhoneNormalizer::normalize((string) ($row['parent_phone'] ?? $row['no_wa_ortu'] ?? '')),
                    'is_active' => true,
                ]
            );

            $this->importedCount++;
        }
    }

    /**
     * Infer a concise grade level (max 10 chars) from classroom name such as "XII-RPL-1", "XI IPA 2", "7B", or "TK-A".
     */
    protected function inferGradeLevel(string $classroomName): string
    {
        $clean = trim($classroomName);

        if (preg_match('/^(XII|XI|X|IX|VIII|VII|VI|V|IV|III|II|I)(?=\b|[-_\s0-9])/i', $clean, $matches) === 1) {
            return strtoupper($matches[1]);
        }

        if (preg_match('/^(\d{1,2})/', $clean, $matches) === 1) {
            return $matches[1];
        }

        $firstSegment = preg_split('/[-\s_]+/', $clean)[0] ?? $clean;

        return Str::limit(strtoupper($firstSegment !== '' ? $firstSegment : '-'), 10, '');
    }
}
