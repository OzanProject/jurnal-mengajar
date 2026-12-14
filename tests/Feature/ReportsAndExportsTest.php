<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\JournalAttendance;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeachingJournal;
use App\Models\User;
use App\Services\DocumentSignatureService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsAndExportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_monthly_pdf_and_qr_document_verification_work_properly(): void
    {
        $year = AcademicYear::factory()->active()->create();
        $teacher = User::factory()->guru()->create();
        $otherTeacher = User::factory()->guru()->create();
        $classroom = Classroom::factory()->create(['academic_year_id' => $year->id]);
        $subject = Subject::factory()->create();

        TeachingJournal::factory()->verified()->create([
            'academic_year_id' => $year->id,
            'teacher_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
            'date' => '2026-12-10',
        ]);

        $response = $this->actingAs($teacher)
            ->get(route('reports.teacher-monthly.pdf', ['month' => '2026-12']));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));

        // Public QR verification valid token & invalid token
        $sigService = app(DocumentSignatureService::class);
        $validToken = $sigService->generateToken($teacher, '2026-12', SchoolSetting::current());

        $this->get(route('documents.verify', ['token' => $validToken]))
            ->assertOk()
            ->assertSee('Dokumen Terverifikasi Resmi')
            ->assertSee($teacher->name);

        $this->get(route('documents.verify', ['token' => 'invalid-token-xyz']))
            ->assertOk()
            ->assertSee('Tanda Tangan Tidak Valid');

        // Teacher cannot access school-wide compliance export.
        $this->actingAs($otherTeacher)
            ->get(route('reports.teacher-compliance', ['format' => 'excel']))
            ->assertForbidden();
    }

    public function test_principal_and_admin_can_export_compliance_and_student_attendance_pdf_and_excel(): void
    {
        $year = AcademicYear::factory()->active()->create();
        $kepsek = User::factory()->kepsek()->create();
        $teacher = User::factory()->guru()->create();
        $classroom = Classroom::factory()->create(['academic_year_id' => $year->id]);
        $subject = Subject::factory()->create();
        $student = Student::factory()->create(['classroom_id' => $classroom->id]);

        $journal = TeachingJournal::factory()->verified()->create([
            'academic_year_id' => $year->id,
            'teacher_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
            'date' => now()->toDateString(),
        ]);

        JournalAttendance::query()->create([
            'teaching_journal_id' => $journal->id,
            'student_id' => $student->id,
            'status' => AttendanceStatus::Alpa,
        ]);

        $this->actingAs($kepsek)
            ->get(route('reports.teacher-compliance', ['format' => 'pdf']))
            ->assertOk();

        $this->actingAs($kepsek)
            ->get(route('reports.teacher-compliance', ['format' => 'excel']))
            ->assertOk();

        $this->actingAs($kepsek)
            ->get(route('reports.student-attendance', ['format' => 'pdf']))
            ->assertOk();

        $this->actingAs($kepsek)
            ->get(route('reports.student-attendance', ['format' => 'excel']))
            ->assertOk();
    }

    public function test_frequent_truants_ranking_and_exports_work_for_admin_principal_and_scoped_teacher(): void
    {
        $year = AcademicYear::factory()->active()->create();
        $kepsek = User::factory()->kepsek()->create();
        $teacherA = User::factory()->guru()->create(['name' => 'Wali Kelas A']);
        $teacherB = User::factory()->guru()->create(['name' => 'Guru Kelas B']);

        $classA = Classroom::factory()->create([
            'academic_year_id' => $year->id,
            'name' => '8A',
            'homeroom_teacher_id' => $teacherA->id,
        ]);
        $classB = Classroom::factory()->create([
            'academic_year_id' => $year->id,
            'name' => '8B',
            'homeroom_teacher_id' => $teacherB->id,
        ]);

        $math = Subject::factory()->create(['code' => 'MTK', 'name' => 'Matematika']);
        $ipa = Subject::factory()->create(['code' => 'IPA', 'name' => 'Ilmu Pengetahuan Alam']);

        $heavyTruant = Student::factory()->create([
            'classroom_id' => $classA->id,
            'name' => 'Budi Sering Bolos',
            'parent_phone' => '6281234567890',
        ]);
        $mildTruant = Student::factory()->create([
            'classroom_id' => $classB->id,
            'name' => 'Siti Sekali Alpa',
        ]);
        $sickOnly = Student::factory()->create([
            'classroom_id' => $classA->id,
            'name' => 'Andi Hanya Sakit',
        ]);

        // Heavy truant skips 3 different days (3 sessions -> Kritis)
        foreach ([0, 1, 2] as $daysAgo) {
            $j = TeachingJournal::factory()->verified()->create([
                'academic_year_id' => $year->id,
                'teacher_id' => $teacherA->id,
                'classroom_id' => $classA->id,
                'subject_id' => $daysAgo === 0 ? $ipa->id : $math->id,
                'date' => now()->subDays($daysAgo)->toDateString(),
            ]);

            JournalAttendance::query()->create([
                'teaching_journal_id' => $j->id,
                'student_id' => $heavyTruant->id,
                'status' => AttendanceStatus::Alpa,
            ]);

            if ($daysAgo === 0) {
                JournalAttendance::query()->create([
                    'teaching_journal_id' => $j->id,
                    'student_id' => $sickOnly->id,
                    'status' => AttendanceStatus::Sakit,
                ]);
            }
        }

        // Mild truant skips 1 session in Class B
        $jB = TeachingJournal::factory()->verified()->create([
            'academic_year_id' => $year->id,
            'teacher_id' => $teacherB->id,
            'classroom_id' => $classB->id,
            'subject_id' => $math->id,
            'date' => now()->toDateString(),
        ]);
        JournalAttendance::query()->create([
            'teaching_journal_id' => $jB->id,
            'student_id' => $mildTruant->id,
            'status' => AttendanceStatus::Alpa,
        ]);

        // Principal sees ranked list on /laporan (heavy truant first, sick-only excluded)
        $indexResp = $this->actingAs($kepsek)->get(route('reports.index', [
            'truant_date_from' => now()->subDays(10)->toDateString(),
            'truant_date_to' => now()->toDateString(),
        ]));
        $indexResp->assertOk()
            ->assertSee('Budi Sering Bolos')
            ->assertSee('Siti Sekali Alpa')
            ->assertDontSee('Andi Hanya Sakit')
            ->assertSee('Kritis (Panggilan Ortu / SP)')
            ->assertSee('Matematika (2×)')
            ->assertSee('https://wa.me/6281234567890');

        $truants = $indexResp->viewData('truants');
        $this->assertSame('Budi Sering Bolos', $truants->first()['student_name']);
        $this->assertSame(3, $truants->first()['alpa_sessions']);
        $this->assertSame(3, $truants->first()['alpa_days']);

        // Min Alpa threshold filters out mild truant
        $filteredResp = $this->actingAs($kepsek)->get(route('reports.index', [
            'truant_date_from' => now()->subDays(10)->toDateString(),
            'truant_date_to' => now()->toDateString(),
            'min_alpa' => 3,
        ]));
        $filteredResp->assertOk()
            ->assertSee('Budi Sering Bolos')
            ->assertDontSee('Siti Sekali Alpa');

        // Teacher A only sees Class A students (never Class B)
        $teacherResp = $this->actingAs($teacherA)->get(route('reports.index', [
            'truant_date_from' => now()->subDays(10)->toDateString(),
            'truant_date_to' => now()->toDateString(),
        ]));
        $teacherResp->assertOk()
            ->assertSee('Budi Sering Bolos')
            ->assertDontSee('Siti Sekali Alpa');

        // Official PDF & Excel exports succeed
        $pdfResp = $this->actingAs($kepsek)->get(route('reports.frequent-truants', [
            'date_from' => now()->subDays(10)->toDateString(),
            'date_to' => now()->toDateString(),
            'format' => 'pdf',
        ]));
        $pdfResp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('content-type'));

        $this->actingAs($kepsek)->get(route('reports.frequent-truants', [
            'date_from' => now()->subDays(10)->toDateString(),
            'date_to' => now()->toDateString(),
            'format' => 'excel',
        ]))->assertOk();
    }

    public function test_frequent_truants_supports_quick_presets_and_custom_lesson_period_range(): void
    {
        $year = AcademicYear::factory()->active()->create();
        $kepsek = User::factory()->kepsek()->create();
        $guru = User::factory()->guru()->create();
        $classroom = Classroom::factory()->create(['academic_year_id' => $year->id, 'name' => '9A']);
        $subject = Subject::factory()->create();

        $morningSkipper = Student::factory()->create(['classroom_id' => $classroom->id, 'name' => 'Bolos Jam Pagi']);
        $afternoonSkipper = Student::factory()->create(['classroom_id' => $classroom->id, 'name' => 'Bolos Jam Siang']);

        $morningJournal = TeachingJournal::factory()->verified()->create([
            'academic_year_id' => $year->id,
            'teacher_id' => $guru->id,
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
            'date' => now()->toDateString(),
            'start_period' => 1,
            'end_period' => 2,
        ]);
        JournalAttendance::query()->create([
            'teaching_journal_id' => $morningJournal->id,
            'student_id' => $morningSkipper->id,
            'status' => AttendanceStatus::Alpa,
        ]);

        $afternoonJournal = TeachingJournal::factory()->verified()->create([
            'academic_year_id' => $year->id,
            'teacher_id' => $guru->id,
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
            'date' => now()->toDateString(),
            'start_period' => 6,
            'end_period' => 8,
        ]);
        JournalAttendance::query()->create([
            'teaching_journal_id' => $afternoonJournal->id,
            'student_id' => $afternoonSkipper->id,
            'status' => AttendanceStatus::Alpa,
        ]);

        // Preset "today" + custom period window Jam ke-5 s.d. Jam ke-8 only shows afternoon skipper
        $resp = $this->actingAs($kepsek)->get(route('reports.index', [
            'truant_preset' => 'today',
            'period_from' => 5,
            'period_to' => 8,
        ]));

        $resp->assertOk()
            ->assertSee('Bolos Jam Siang')
            ->assertDontSee('Bolos Jam Pagi');

        // PDF export with custom period range also succeeds
        $this->actingAs($kepsek)->get(route('reports.frequent-truants', [
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'period_from' => 5,
            'period_to' => 8,
            'format' => 'pdf',
        ]))->assertOk();
    }
}
