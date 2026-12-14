<?php

namespace Tests\Unit;

use App\Enums\AttendanceStatus;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\JournalAttendance;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeachingJournal;
use App\Models\User;
use App\Support\PhoneNormalizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhoneNormalizerAndAttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_phone_normalizer_converts_indonesian_formats_to_628(): void
    {
        $this->assertSame('6281234567890', PhoneNormalizer::normalize('0812-3456-7890'));
        $this->assertSame('6281234567890', PhoneNormalizer::normalize('+62 812 3456 7890'));
        $this->assertSame('6281234567890', PhoneNormalizer::normalize('6281234567890'));
        $this->assertSame('6281234567890', PhoneNormalizer::normalize('81234567890'));
        $this->assertNull(PhoneNormalizer::normalize('   '));
        $this->assertNull(PhoneNormalizer::normalize(null));
    }

    public function test_sparse_attendance_uses_historical_snapshot_accurately(): void
    {
        $year = AcademicYear::factory()->active()->create();
        $teacher = User::factory()->guru()->create();
        $classroom = Classroom::factory()->create(['academic_year_id' => $year->id, 'homeroom_teacher_id' => $teacher->id]);
        $subject = Subject::factory()->create();

        $students = Student::factory()->count(10)->create(['classroom_id' => $classroom->id]);

        $journal = TeachingJournal::factory()->create([
            'academic_year_id' => $year->id,
            'teacher_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
            'total_students_snapshot' => 10,
        ]);

        JournalAttendance::query()->create(['teaching_journal_id' => $journal->id, 'student_id' => $students[0]->id, 'status' => AttendanceStatus::Sakit]);
        JournalAttendance::query()->create(['teaching_journal_id' => $journal->id, 'student_id' => $students[1]->id, 'status' => AttendanceStatus::Izin]);
        JournalAttendance::query()->create(['teaching_journal_id' => $journal->id, 'student_id' => $students[2]->id, 'status' => AttendanceStatus::Alpa]);

        // Add 5 new students later; historical present count must remain based on snapshot (10 - 3 = 7).
        Student::factory()->count(5)->create(['classroom_id' => $classroom->id]);

        $summary = $journal->fresh(['attendances'])->attendanceSummary();

        $this->assertSame(7, $summary['hadir']);
        $this->assertSame(1, $summary['sakit']);
        $this->assertSame(1, $summary['izin']);
        $this->assertSame(1, $summary['alpa']);
        $this->assertSame(10, $summary['total']);
    }
}
