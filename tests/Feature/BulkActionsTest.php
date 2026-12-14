<?php

namespace Tests\Feature;

use App\Enums\JournalStatus;
use App\Enums\WhatsappLogStatus;
use App\Enums\WhatsappLogType;
use App\Jobs\SendWhatsappNotificationJob;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\DutySchedule;
use App\Models\Holiday;
use App\Models\LessonPeriod;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeachingJournal;
use App\Models\TeachingSchedule;
use App\Models\User;
use App\Models\WhatsappLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class BulkActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_bulk_actions_for_students_support_activate_deactivate_move_classroom_and_delete(): void
    {
        $admin = User::factory()->admin()->create();
        $year = AcademicYear::factory()->active()->create();
        $classA = Classroom::factory()->create(['academic_year_id' => $year->id, 'name' => 'X-1']);
        $classB = Classroom::factory()->create(['academic_year_id' => $year->id, 'name' => 'X-2']);

        $s1 = Student::factory()->create(['classroom_id' => $classA->id, 'is_active' => true]);
        $s2 = Student::factory()->create(['classroom_id' => $classA->id, 'is_active' => true]);
        $s3 = Student::factory()->create(['classroom_id' => $classA->id, 'is_active' => true]);

        $this->actingAs($admin)
            ->post(route('admin.students.bulk-action'), [
                'action' => 'deactivate',
                'ids' => [$s1->id, $s2->id],
            ])
            ->assertRedirect();

        $this->assertFalse($s1->fresh()->is_active);
        $this->assertFalse($s2->fresh()->is_active);
        $this->assertTrue($s3->fresh()->is_active);

        $this->actingAs($admin)
            ->post(route('admin.students.bulk-action'), [
                'action' => 'activate',
                'ids' => [$s1->id],
            ])
            ->assertRedirect();

        $this->assertTrue($s1->fresh()->is_active);

        $this->actingAs($admin)
            ->post(route('admin.students.bulk-action'), [
                'action' => 'move_classroom',
                'ids' => [$s1->id, $s2->id],
                'target_classroom_id' => $classB->id,
            ])
            ->assertRedirect();

        $this->assertSame($classB->id, $s1->fresh()->classroom_id);
        $this->assertSame($classB->id, $s2->fresh()->classroom_id);

        $this->actingAs($admin)
            ->post(route('admin.students.bulk-action'), [
                'action' => 'delete',
                'ids' => [$s1->id, $s2->id],
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('students', ['id' => $s1->id]);
        $this->assertDatabaseMissing('students', ['id' => $s2->id]);
        $this->assertDatabaseHas('students', ['id' => $s3->id]);
    }

    public function test_admin_teacher_bulk_actions_only_affect_guru_accounts(): void
    {
        $admin = User::factory()->admin()->create();
        $principal = User::factory()->kepsek()->create(['is_active' => true]);
        $guru1 = User::factory()->guru()->create(['is_active' => true]);
        $guru2 = User::factory()->guru()->create(['is_active' => true]);

        $this->actingAs($admin)
            ->post(route('admin.teachers.bulk-action'), [
                'action' => 'deactivate',
                'ids' => [$guru1->id, $principal->id],
            ])
            ->assertRedirect();

        $this->assertFalse($guru1->fresh()->is_active);
        $this->assertTrue($principal->fresh()->is_active);

        $this->actingAs($admin)
            ->post(route('admin.teachers.bulk-action'), [
                'action' => 'delete',
                'ids' => [$guru1->id, $guru2->id, $principal->id],
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('users', ['id' => $guru1->id]);
        $this->assertDatabaseMissing('users', ['id' => $guru2->id]);
        $this->assertDatabaseHas('users', ['id' => $principal->id]);
    }

    public function test_admin_bulk_delete_works_for_subjects_classrooms_schedules_holidays_and_wa_logs(): void
    {
        Queue::fake();

        $admin = User::factory()->admin()->create();
        $year = AcademicYear::factory()->active()->create();
        $guru = User::factory()->guru()->create();

        $sub1 = Subject::factory()->create(['code' => 'M1']);
        $sub2 = Subject::factory()->create(['code' => 'M2']);
        $class1 = Classroom::factory()->create(['academic_year_id' => $year->id, 'name' => '7A']);
        $class2 = Classroom::factory()->create(['academic_year_id' => $year->id, 'name' => '7B']);

        $sched1 = TeachingSchedule::factory()->create([
            'academic_year_id' => $year->id,
            'teacher_id' => $guru->id,
            'classroom_id' => $class1->id,
            'subject_id' => $sub1->id,
            'day_of_week' => 1,
            'start_period' => 1,
            'end_period' => 2,
        ]);

        $holiday1 = Holiday::query()->create([
            'academic_year_id' => $year->id,
            'date' => '2026-08-17',
            'name' => 'HUT RI',
        ]);

        $waFailed = WhatsappLog::query()->create([
            'recipient_phone' => '6281200000011',
            'recipient_name' => 'Guru Gagal',
            'type' => WhatsappLogType::Reminder,
            'message' => 'Test',
            'status' => WhatsappLogStatus::Failed,
        ]);
        $waSent = WhatsappLog::query()->create([
            'recipient_phone' => '6281200000012',
            'recipient_name' => 'Guru Terkirim',
            'type' => WhatsappLogType::Reminder,
            'message' => 'Test 2',
            'status' => WhatsappLogStatus::Sent,
        ]);

        // Bulk delete schedule
        $this->actingAs($admin)
            ->post(route('admin.schedules.bulk-action'), ['action' => 'delete', 'ids' => [$sched1->id]])
            ->assertRedirect();
        $this->assertDatabaseMissing('teaching_schedules', ['id' => $sched1->id]);

        // Bulk delete subjects
        $this->actingAs($admin)
            ->post(route('admin.subjects.bulk-action'), ['action' => 'delete', 'ids' => [$sub1->id, $sub2->id]])
            ->assertRedirect();
        $this->assertDatabaseMissing('subjects', ['id' => $sub1->id]);
        $this->assertDatabaseMissing('subjects', ['id' => $sub2->id]);

        // Bulk delete classrooms
        $this->actingAs($admin)
            ->post(route('admin.classrooms.bulk-action'), ['action' => 'delete', 'ids' => [$class1->id, $class2->id]])
            ->assertRedirect();
        $this->assertDatabaseMissing('classrooms', ['id' => $class1->id]);

        // Bulk delete holiday
        $this->actingAs($admin)
            ->post(route('admin.holidays.bulk-action'), ['action' => 'delete', 'ids' => [$holiday1->id]])
            ->assertRedirect();
        $this->assertDatabaseMissing('holidays', ['id' => $holiday1->id]);

        // Bulk retry WA logs (only Failed should be re-queued)
        $this->actingAs($admin)
            ->post(route('admin.whatsapp-logs.bulk-action'), ['action' => 'retry', 'ids' => [$waFailed->id, $waSent->id]])
            ->assertRedirect();

        Queue::assertPushed(SendWhatsappNotificationJob::class, 1);
        $this->assertSame(WhatsappLogStatus::Pending, $waFailed->fresh()->status);
        $this->assertSame(WhatsappLogStatus::Sent, $waSent->fresh()->status);

        // Bulk delete WA logs
        $this->actingAs($admin)
            ->post(route('admin.whatsapp-logs.bulk-action'), ['action' => 'delete', 'ids' => [$waFailed->id, $waSent->id]])
            ->assertRedirect();
        $this->assertSame(0, WhatsappLog::query()->count());
    }

    public function test_teacher_and_principal_bulk_journal_actions_respect_status_locks(): void
    {
        $year = AcademicYear::factory()->active()->create();
        $classroom = Classroom::factory()->create(['academic_year_id' => $year->id]);
        $subject = Subject::factory()->create();
        $guru = User::factory()->guru()->create();
        $otherGuru = User::factory()->guru()->create();
        $kepsek = User::factory()->kepsek()->create();

        $draft = TeachingJournal::factory()->create([
            'academic_year_id' => $year->id,
            'teacher_id' => $guru->id,
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
            'status' => JournalStatus::Draft,
        ]);

        $verified = TeachingJournal::factory()->create([
            'academic_year_id' => $year->id,
            'teacher_id' => $guru->id,
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
            'status' => JournalStatus::Verified,
            'verified_by' => $kepsek->id,
            'verified_at' => now(),
        ]);

        $otherDraft = TeachingJournal::factory()->create([
            'academic_year_id' => $year->id,
            'teacher_id' => $otherGuru->id,
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
            'status' => JournalStatus::Draft,
        ]);

        // Teacher bulk submit own Draft (cannot affect other teacher's journal)
        $this->actingAs($guru)
            ->post(route('guru.journals.bulk-action'), [
                'action' => 'submit',
                'ids' => [$draft->id, $otherDraft->id],
            ])
            ->assertRedirect(route('guru.journals.index'));

        $this->assertSame(JournalStatus::Submitted, $draft->fresh()->status);
        $this->assertSame(JournalStatus::Draft, $otherDraft->fresh()->status);

        // Principal bulk revision on Submitted journal
        $this->actingAs($kepsek)
            ->post(route('kepsek.supervision.bulk-revision'), [
                'journal_ids' => [$draft->id, $verified->id],
                'principal_note' => 'Lengkapi evaluasi pembelajaran dan daftar hadir siswa.',
            ])
            ->assertRedirect(route('kepsek.supervision.index'));

        $this->assertSame(JournalStatus::Revision, $draft->fresh()->status);
        $this->assertSame('Lengkapi evaluasi pembelajaran dan daftar hadir siswa.', $draft->fresh()->principal_note);
        $this->assertSame(JournalStatus::Verified, $verified->fresh()->status);

        // Teacher bulk delete removes Revision journal but preserves Verified journal
        $this->actingAs($guru)
            ->post(route('guru.journals.bulk-action'), [
                'action' => 'delete',
                'ids' => [$draft->id, $verified->id, $otherDraft->id],
            ])
            ->assertRedirect(route('guru.journals.index'));

        $this->assertDatabaseMissing('teaching_journals', ['id' => $draft->id]);
        $this->assertDatabaseHas('teaching_journals', ['id' => $verified->id]);
        $this->assertDatabaseHas('teaching_journals', ['id' => $otherDraft->id]);
    }

    public function test_admin_bulk_actions_work_for_lesson_periods_duty_schedules_and_managed_users(): void
    {
        $admin = User::factory()->admin()->create(['is_active' => true]);
        $otherAdmin = User::factory()->admin()->create(['is_active' => true]);
        $guru = User::factory()->guru()->create(['is_active' => true]);
        $year = AcademicYear::factory()->active()->create();

        $p1 = LessonPeriod::query()->create([
            'period_number' => 1,
            'start_time' => '07:00:00',
            'end_time' => '07:40:00',
            'friday_start_time' => '07:15:00',
            'friday_end_time' => '07:50:00',
            'label' => 'Jam ke-1',
        ]);
        $p2 = LessonPeriod::query()->create([
            'period_number' => 2,
            'start_time' => '07:40:00',
            'end_time' => '08:20:00',
            'label' => 'Jam ke-2',
        ]);

        // Bulk clear Friday times on lesson periods
        $this->actingAs($admin)
            ->post(route('admin.lesson-periods.bulk-action'), [
                'action' => 'clear_friday',
                'ids' => [$p1->id],
            ])
            ->assertRedirect(route('admin.lesson-periods.index'));

        $this->assertNull($p1->fresh()->friday_start_time);
        $this->assertNull($p1->fresh()->friday_end_time);

        // Bulk delete lesson periods
        $this->actingAs($admin)
            ->post(route('admin.lesson-periods.bulk-action'), [
                'action' => 'delete',
                'ids' => [$p1->id, $p2->id],
            ])
            ->assertRedirect(route('admin.lesson-periods.index'));

        $this->assertSame(0, LessonPeriod::query()->count());

        // Bulk assign multiple teachers via teacher_ids[] then bulk delete duty schedules
        $guruExtra = User::factory()->guru()->create(['is_active' => true]);

        $this->actingAs($admin)
            ->post(route('admin.duty-schedules.store'), [
                'day_of_week' => 1,
                'teacher_ids' => [$guru->id, $guruExtra->id],
                'notes' => 'Tim Piket Senin',
            ])
            ->assertRedirect(route('admin.duty-schedules.index'));

        $dutyIds = DutySchedule::query()->pluck('id')->all();
        $this->assertCount(2, $dutyIds);

        $this->actingAs($admin)
            ->post(route('admin.duty-schedules.bulk-action'), [
                'action' => 'delete',
                'ids' => $dutyIds,
            ])
            ->assertRedirect(route('admin.duty-schedules.index'));

        $this->assertSame(0, DutySchedule::query()->count());

        // Bulk actions on managed users never affect self or Guru accounts
        $this->actingAs($admin)
            ->post(route('admin.users.bulk-action'), [
                'action' => 'deactivate',
                'ids' => [$admin->id, $otherAdmin->id, $guru->id],
            ])
            ->assertRedirect();

        $this->assertTrue($admin->fresh()->is_active);
        $this->assertFalse($otherAdmin->fresh()->is_active);
        $this->assertTrue($guru->fresh()->is_active);

        $this->actingAs($admin)
            ->post(route('admin.users.bulk-action'), [
                'action' => 'delete',
                'ids' => [$admin->id, $otherAdmin->id, $guru->id],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
        $this->assertDatabaseMissing('users', ['id' => $otherAdmin->id]);
        $this->assertDatabaseHas('users', ['id' => $guru->id]);
    }
}
