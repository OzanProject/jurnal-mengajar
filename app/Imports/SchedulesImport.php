<?php

namespace App\Imports;

use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Subject;
use App\Models\TeachingSchedule;
use App\Models\User;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class SchedulesImport implements SkipsEmptyRows, ToCollection, WithHeadingRow
{
    public int $importedCount = 0;

    public int $skippedCount = 0;

    public function __construct(private readonly ?int $academicYearId = null) {}

    public function collection(Collection $rows): void
    {
        $academicYearId = $this->academicYearId ?? AcademicYear::active()?->id;

        if (! $academicYearId) {
            return;
        }

        /** @var array<string, User> $teachersByEmail */
        $teachersByEmail = [];
        /** @var array<string, User> $teachersByCode */
        $teachersByCode = [];

        foreach (User::query()->where('role', UserRole::Guru)->get() as $teacher) {
            /** @var User $teacher */
            $teachersByEmail[strtolower(trim($teacher->email))] = $teacher;
            if (! empty($teacher->teacher_code)) {
                $teachersByCode[strtolower(trim((string) $teacher->teacher_code))] = $teacher;
            }
        }

        /** @var array<string, Subject> $subjects */
        $subjects = [];
        foreach (Subject::query()->get() as $subject) {
            /** @var Subject $subject */
            $subjects[strtolower(trim($subject->code))] = $subject;
        }

        /** @var array<string, Classroom> $classrooms */
        $classrooms = [];
        foreach (Classroom::query()->where('academic_year_id', $academicYearId)->get() as $classroom) {
            /** @var Classroom $classroom */
            $classrooms[strtolower(trim($classroom->name))] = $classroom;
        }

        $dayMap = [
            'senin' => 1, '1' => 1,
            'selasa' => 2, '2' => 2,
            'rabu' => 3, '3' => 3,
            'kamis' => 4, '4' => 4,
            'jumat' => 5, "jum'at" => 5, '5' => 5,
            'sabtu' => 6, '6' => 6,
        ];

        foreach ($rows as $row) {
            $teacherEmail = strtolower(trim((string) ($row['email_guru'] ?? $row['teacher_email'] ?? '')));
            $teacherCode = strtolower(trim((string) ($row['kode_guru'] ?? $row['kd_guru'] ?? $row['teacher_code'] ?? '')));
            $subjectCode = strtolower(trim((string) ($row['kode_mapel'] ?? $row['subject_code'] ?? '')));
            $classroomName = strtolower(trim((string) ($row['kelas'] ?? $row['classroom'] ?? '')));
            $dayKey = strtolower(trim((string) ($row['hari'] ?? $row['day_of_week'] ?? '')));
            $startPeriod = (int) ($row['jam_mulai'] ?? $row['start_period'] ?? 0);
            $endPeriod = (int) ($row['jam_selesai'] ?? $row['end_period'] ?? $startPeriod);

            $teacher = $teachersByEmail[$teacherEmail] ?? ($teachersByCode[$teacherCode] ?? null);
            $subject = $subjects[$subjectCode] ?? null;
            $classroom = $classrooms[$classroomName] ?? null;

            if (
                ! $teacher
                || ! $subject
                || ! $classroom
                || ! isset($dayMap[$dayKey])
                || $startPeriod < 1
                || $endPeriod < $startPeriod
            ) {
                $this->skippedCount++;

                continue;
            }

            TeachingSchedule::query()->firstOrCreate([
                'academic_year_id' => $academicYearId,
                'teacher_id' => $teacher->id,
                'subject_id' => $subject->id,
                'classroom_id' => $classroom->id,
                'day_of_week' => $dayMap[$dayKey],
                'start_period' => $startPeriod,
                'end_period' => $endPeriod,
            ]);

            $this->importedCount++;
        }
    }
}
