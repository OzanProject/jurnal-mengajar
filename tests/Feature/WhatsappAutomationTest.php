<?php

namespace Tests\Feature;

use App\Enums\JournalStatus;
use App\Enums\WhatsappLogStatus;
use App\Enums\WhatsappLogType;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Holiday;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeachingJournal;
use App\Models\TeachingSchedule;
use App\Models\User;
use App\Models\WhatsappLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsappAutomationTest extends TestCase
{
    use RefreshDatabase;

    protected function enableWhatsapp(): SchoolSetting
    {
        $setting = SchoolSetting::current();
        $setting->update([
            'wa_enabled' => true,
            'wa_gateway_url' => 'https://api.fonnte.com/send',
            'wa_api_token' => 'test-token-123',
            'principal_phone' => '6281200000001',
            'wa_alpa_alert_enabled' => true,
            'wa_notify_parent' => true,
        ]);

        return $setting->fresh();
    }

    public function test_daily_teacher_reminder_skips_filled_and_holidays_and_reminds_unfilled_or_draft(): void
    {
        Http::fake(['*' => Http::response(['status' => true], 200)]);
        $this->enableWhatsapp();

        $year = AcademicYear::factory()->active()->create();
        $teacherFilled = User::factory()->guru()->create(['phone' => '6281200000101']);
        $teacherDraft = User::factory()->guru()->create(['phone' => '6281200000102']);
        $classroomA = Classroom::factory()->create(['academic_year_id' => $year->id]);
        $classroomB = Classroom::factory()->create(['academic_year_id' => $year->id]);
        $subject = Subject::factory()->create();

        // Monday 2026-12-14 -> day_of_week = 1
        $monday = '2026-12-14';
        $schedFilled = TeachingSchedule::factory()->create([
            'academic_year_id' => $year->id,
            'teacher_id' => $teacherFilled->id,
            'classroom_id' => $classroomA->id,
            'subject_id' => $subject->id,
            'day_of_week' => 1,
        ]);
        $schedDraft = TeachingSchedule::factory()->create([
            'academic_year_id' => $year->id,
            'teacher_id' => $teacherDraft->id,
            'classroom_id' => $classroomB->id,
            'subject_id' => $subject->id,
            'day_of_week' => 1,
        ]);

        TeachingJournal::factory()->create([
            'academic_year_id' => $year->id,
            'schedule_id' => $schedFilled->id,
            'teacher_id' => $teacherFilled->id,
            'classroom_id' => $classroomA->id,
            'subject_id' => $subject->id,
            'date' => $monday,
            'status' => JournalStatus::Submitted,
        ]);
        TeachingJournal::factory()->draft()->create([
            'academic_year_id' => $year->id,
            'schedule_id' => $schedDraft->id,
            'teacher_id' => $teacherDraft->id,
            'classroom_id' => $classroomB->id,
            'subject_id' => $subject->id,
            'date' => $monday,
        ]);

        $this->artisan('jurnal:send-teacher-reminder', ['--date' => $monday])->assertSuccessful();

        $this->assertSame(1, WhatsappLog::query()->where('type', WhatsappLogType::Reminder)->count());
        $log = WhatsappLog::query()->where('type', WhatsappLogType::Reminder)->firstOrFail();
        $this->assertSame('6281200000102', $log->recipient_phone);
        $this->assertSame(WhatsappLogStatus::Sent, $log->status);

        // Holiday must be skipped cleanly.
        Holiday::query()->create(['academic_year_id' => $year->id, 'date' => '2026-12-21', 'name' => 'Libur Semester']);
        $this->artisan('jurnal:send-teacher-reminder', ['--date' => '2026-12-21'])->assertSuccessful();
        $this->assertSame(1, WhatsappLog::query()->where('type', WhatsappLogType::Reminder)->count());
    }

    public function test_daily_principal_digest_sends_summary_to_principal_phone(): void
    {
        Http::fake(['*' => Http::response(['status' => true], 200)]);
        $this->enableWhatsapp();

        $year = AcademicYear::factory()->active()->create();
        $teacher = User::factory()->guru()->create();
        $classroom = Classroom::factory()->create(['academic_year_id' => $year->id]);
        $subject = Subject::factory()->create();

        TeachingSchedule::factory()->create([
            'academic_year_id' => $year->id,
            'teacher_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
            'day_of_week' => 1,
        ]);

        $this->artisan('jurnal:send-principal-digest', ['--date' => '2026-12-14'])->assertSuccessful();

        $log = WhatsappLog::query()->where('type', WhatsappLogType::DailyDigest)->firstOrFail();
        $this->assertSame('6281200000001', $log->recipient_phone);
        $this->assertSame(WhatsappLogStatus::Sent, $log->status);
        $this->assertStringContainsString('RINGKASAN HARIAN KBM', $log->message);
    }

    public function test_alpa_alert_triggers_on_submit_not_draft_and_admin_can_retry_failed_log(): void
    {
        Http::fake(['*' => Http::response(['status' => true], 200)]);
        $this->enableWhatsapp();

        $year = AcademicYear::factory()->active()->create();
        $admin = User::factory()->admin()->create();
        $homeroom = User::factory()->guru()->create(['phone' => '6281200000201']);
        $teacher = User::factory()->guru()->create(['phone' => '6281200000202']);
        $classroom = Classroom::factory()->create([
            'academic_year_id' => $year->id,
            'homeroom_teacher_id' => $homeroom->id,
        ]);
        $subject = Subject::factory()->create();
        $student = Student::factory()->create([
            'classroom_id' => $classroom->id,
            'parent_phone' => '6281300000999',
        ]);

        // 1. Draft must NOT trigger Alpa alert.
        $this->actingAs($teacher)->post(route('guru.journals.store'), [
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
            'date' => '2026-12-14',
            'start_period' => 1,
            'end_period' => 2,
            'topic' => 'Materi Draft',
            'learning_activities' => 'Kegiatan Draft',
            'submit_action' => 'draft',
            'attendances' => [$student->id => 'A'],
        ])->assertRedirect(route('guru.dashboard'));

        $this->assertSame(0, WhatsappLog::query()->where('type', WhatsappLogType::AlpaAlert)->count());

        // 2. Submitting triggers Alpa alert to Homeroom Teacher + Parent.
        $journal = TeachingJournal::query()->firstOrFail();
        $this->actingAs($teacher)->put(route('guru.journals.update', $journal), [
            'start_period' => 1,
            'end_period' => 2,
            'topic' => 'Materi Final',
            'learning_activities' => 'Kegiatan Final',
            'submit_action' => 'submitted',
            'attendances' => [$student->id => 'A'],
        ])->assertRedirect(route('guru.journals.show', $journal));

        $this->assertSame(2, WhatsappLog::query()->where('type', WhatsappLogType::AlpaAlert)->where('status', WhatsappLogStatus::Sent)->count());

        // 3. Admin retries a failed log -> becomes Sent.
        $failedLog = WhatsappLog::query()->create([
            'recipient_phone' => '6281200000555',
            'recipient_name' => 'Guru Uji Retry',
            'type' => WhatsappLogType::Revision,
            'message' => 'Test retry message',
            'status' => WhatsappLogStatus::Failed,
            'response_payload' => 'Timeout',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.whatsapp-logs.retry', $failedLog))
            ->assertRedirect(route('admin.whatsapp-logs.index'));

        $this->assertSame(WhatsappLogStatus::Sent, $failedLog->fresh()->status);
    }
}
