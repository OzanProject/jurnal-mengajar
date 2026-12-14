<?php

namespace Tests\Feature;

use App\Imports\SchedulesImport;
use App\Imports\TeachersImport;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\DutySchedule;
use App\Models\LessonPeriod;
use App\Models\Subject;
use App\Models\TeachingSchedule;
use App\Models\User;
use App\Services\ScheduleMatrixService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class BlockScheduleBestPracticeTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_code_jp_workload_matrix_view_and_pdf_export_work(): void
    {
        $admin = User::factory()->admin()->create();
        $year = AcademicYear::factory()->active()->create();
        $classroom = Classroom::factory()->create(['academic_year_id' => $year->id, 'name' => 'VII A']);
        $ipa = Subject::factory()->create(['code' => 'IPA', 'name' => 'Ilmu Pengetahuan Alam']);

        // Import teacher with teacher_code = 11
        $teachersImport = new TeachersImport;
        $teachersImport->collection(new Collection([
            ['kode' => '11', 'nama' => 'R Sepira Putri', 'email' => 'sepira@sekolah.sch.id', 'no_wa' => '081200001111'],
        ]));

        $teacher = User::query()->where('email', 'sepira@sekolah.sch.id')->firstOrFail();
        $this->assertSame('11', $teacher->teacher_code);

        // Import block schedule using kode_guru (not email)
        $schedulesImport = new SchedulesImport($year->id);
        $schedulesImport->collection(new Collection([
            ['kode_guru' => '11', 'kode_mapel' => 'IPA', 'kelas' => 'VII A', 'hari' => 'Senin', 'jam_mulai' => 1, 'jam_selesai' => 3],
        ]));

        $this->assertSame(1, $schedulesImport->importedCount);
        $schedule = TeachingSchedule::query()->firstOrFail();
        $this->assertSame(3, $schedule->periods_count);
        $this->assertSame('IPA-11', $schedule->matrix_code);

        // Data Guru page calculates weekly JP load (3 JP)
        $teachersResp = $this->actingAs($admin)->get(route('admin.teachers.index'));
        $teachersResp->assertOk()->assertSee('3 JP');
        $this->assertSame(3, $teachersResp->viewData('totalSchoolJp'));

        // Roster Matrix HTML view renders IPA-11 cell and grand total 3 JP
        $matrixResp = $this->actingAs($admin)->get(route('admin.schedules.index', ['view' => 'matrix']));
        $matrixResp->assertOk()
            ->assertSee('IPA-11')
            ->assertSee('R Sepira Putri')
            ->assertSee('JUMLAH TOTAL');

        // Official Matrix PDF export streams valid application/pdf
        $pdfResp = $this->actingAs($admin)->get(route('admin.schedules.matrix-pdf'));
        $pdfResp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('content-type'));
    }

    public function test_lesson_period_supports_friday_custom_time_override(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.lesson-periods.store'), [
            'period_number' => 5,
            'start_time' => '10:10',
            'end_time' => '10:50',
            'friday_start_time' => '10:20',
            'friday_end_time' => '11:00',
            'label' => 'Jam ke-5',
        ])->assertRedirect(route('admin.lesson-periods.index'));

        $period = LessonPeriod::query()->where('period_number', 5)->firstOrFail();

        $this->assertSame('10:10:00', $period->effectiveStartTime(1));
        $this->assertSame('10:50:00', $period->effectiveEndTime(1));
        $this->assertSame('10:20:00', $period->effectiveStartTime(5));
        $this->assertSame('11:00:00', $period->effectiveEndTime(5));
        $this->assertSame('10:20 - 11:00', $period->timeRangeForDay(5));
    }

    public function test_duty_schedule_crud_and_visibility_on_teacher_and_principal_dashboards(): void
    {
        $admin = User::factory()->admin()->create();
        $kepsek = User::factory()->kepsek()->create();
        $guru = User::factory()->guru()->create(['name' => 'Dian Ardiansyah, S.Kom']);
        $year = AcademicYear::factory()->active()->create();

        $todayDay = now()->dayOfWeekIso <= 6 ? now()->dayOfWeekIso : 1;

        $this->actingAs($admin)->post(route('admin.duty-schedules.store'), [
            'day_of_week' => $todayDay,
            'teacher_id' => $guru->id,
            'notes' => 'Koordinator Piket',
        ])->assertRedirect(route('admin.duty-schedules.index'));

        // Duplicate duty assignment on same day must fail validation
        $this->actingAs($admin)->post(route('admin.duty-schedules.store'), [
            'day_of_week' => $todayDay,
            'teacher_id' => $guru->id,
        ])->assertSessionHasErrors('teacher_id');

        $this->assertSame(1, DutySchedule::query()->count());

        // Visible on Principal Dashboard & Teacher Dashboard when today matches
        if (now()->dayOfWeekIso <= 6) {
            $this->actingAs($kepsek)
                ->get(route('kepsek.dashboard'))
                ->assertOk()
                ->assertSee('Dian Ardiansyah, S.Kom');

            $this->actingAs($guru)
                ->get(route('guru.dashboard'))
                ->assertOk()
                ->assertSee('Anda Bertugas sebagai Guru Piket Hari Ini!');
        }
    }

    public function test_lesson_period_generator_creates_regular_breaks_and_friday_schedule_and_matrix_detects_breaks(): void
    {
        $admin = User::factory()->admin()->create();
        $year = AcademicYear::factory()->active()->create();
        Classroom::factory()->create(['academic_year_id' => $year->id, 'name' => 'VII A']);

        // Extra stale period should be removed when replace_existing=1
        LessonPeriod::query()->create([
            'period_number' => 12,
            'start_time' => '16:00:00',
            'end_time' => '16:40:00',
            'label' => 'Jam ke-12',
        ]);

        $this->actingAs($admin)->post(route('admin.lesson-periods.generate'), [
            'start_time' => '07:15',
            'duration_minutes' => 40,
            'period_count' => 8,
            'break1_after' => 3,
            'break1_minutes' => 15,
            'break2_after' => 6,
            'break2_minutes' => 35,
            'enable_friday' => 1,
            'friday_start_time' => '07:15',
            'friday_duration_minutes' => 35,
            'friday_break_after' => 3,
            'friday_break_minutes' => 15,
            'replace_existing' => 1,
        ])->assertRedirect(route('admin.lesson-periods.index'));

        $this->assertSame(8, LessonPeriod::query()->count());

        $p1 = LessonPeriod::query()->where('period_number', 1)->firstOrFail();
        $p4 = LessonPeriod::query()->where('period_number', 4)->firstOrFail();
        $p7 = LessonPeriod::query()->where('period_number', 7)->firstOrFail();

        $this->assertSame('07:15:00', $p1->start_time);
        $this->assertSame('07:55:00', $p1->end_time);
        $this->assertSame('07:15:00', $p1->friday_start_time);
        $this->assertSame('07:50:00', $p1->friday_end_time);

        // Period 3 ends at 09:15; +15 min break => Period 4 starts at 09:30
        $this->assertSame('09:30:00', $p4->start_time);
        // Friday Period 3 ends at 09:00; +15 min break => Friday Period 4 starts at 09:15
        $this->assertSame('09:15:00', $p4->friday_start_time);

        // Period 6 ends at 11:30; +35 min ISHOMA => Period 7 starts at 12:05
        $this->assertSame('12:05:00', $p7->start_time);

        // Verify ScheduleMatrixService detects breaks accurately for regular days and Friday
        $matrix = app(ScheduleMatrixService::class)->build($year);

        $monday = $matrix['days'][1];
        $this->assertArrayHasKey(3, $monday['breaks_after']);
        $this->assertSame('ISTIRAHAT 1', $monday['breaks_after'][3]['label']);
        $this->assertSame(15, $monday['breaks_after'][3]['minutes']);
        $this->assertSame('09:15 - 09:30', $monday['breaks_after'][3]['time_range']);

        $this->assertArrayHasKey(6, $monday['breaks_after']);
        $this->assertSame('ISTIRAHAT / ISHOMA', $monday['breaks_after'][6]['label']);
        $this->assertSame(35, $monday['breaks_after'][6]['minutes']);
        $this->assertSame('11:30 - 12:05', $monday['breaks_after'][6]['time_range']);
        $this->assertSame(10, $monday['row_count']);

        $friday = $matrix['days'][5];
        $this->assertArrayHasKey(3, $friday['breaks_after']);
        $this->assertSame('09:00 - 09:15', $friday['breaks_after'][3]['time_range']);
        $this->assertArrayNotHasKey(6, $friday['breaks_after']);
        $this->assertSame(9, $friday['row_count']);

        // Matrix web view and PDF export both succeed and display break rows
        $this->actingAs($admin)
            ->get(route('admin.schedules.index', ['view' => 'matrix']))
            ->assertOk()
            ->assertSee('ISTIRAHAT 1')
            ->assertSee('ISTIRAHAT / ISHOMA')
            ->assertSee('Atur Jam');

        $pdfResp = $this->actingAs($admin)->get(route('admin.schedules.matrix-pdf'));
        $pdfResp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('content-type'));
    }
}
