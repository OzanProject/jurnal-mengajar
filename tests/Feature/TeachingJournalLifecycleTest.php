<?php

namespace Tests\Feature;

use App\Enums\JournalStatus;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\JournalAttendance;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeachingJournal;
use App\Models\TeachingSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TeachingJournalLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_create_draft_edit_and_submit_with_sparse_attendance_and_compressed_photo(): void
    {
        Storage::fake('public');

        $year = AcademicYear::factory()->active()->create();
        $teacher = User::factory()->guru()->create();
        $classroom = Classroom::factory()->create(['academic_year_id' => $year->id, 'homeroom_teacher_id' => $teacher->id]);
        $subject = Subject::factory()->create();
        $students = Student::factory()->count(5)->create(['classroom_id' => $classroom->id]);

        $schedule = TeachingSchedule::factory()->create([
            'academic_year_id' => $year->id,
            'teacher_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
            'day_of_week' => 1,
            'start_period' => 1,
            'end_period' => 2,
        ]);

        $photo = UploadedFile::fake()->image('kbm.jpg', 1600, 900);

        $this->actingAs($teacher)
            ->post(route('guru.journals.store'), [
                'schedule_id' => $schedule->id,
                'classroom_id' => $classroom->id,
                'subject_id' => $subject->id,
                'date' => '2026-12-14',
                'start_period' => 1,
                'end_period' => 2,
                'topic' => 'Algoritma Pemrograman Dasar',
                'learning_activities' => 'Praktikum flowchart dan pseudocode.',
                'photo' => $photo,
                'submit_action' => 'draft',
                'attendances' => [
                    $students[0]->id => 'H',
                    $students[1]->id => 'H',
                    $students[2]->id => 'S',
                    $students[3]->id => 'I',
                    $students[4]->id => 'H',
                ],
            ])
            ->assertRedirect(route('guru.dashboard'));

        $journal = TeachingJournal::query()->firstOrFail();

        $this->assertSame(JournalStatus::Draft, $journal->status);
        $this->assertNull($journal->submitted_at);
        $this->assertSame(5, $journal->total_students_snapshot);
        $this->assertSame(2, JournalAttendance::query()->where('teaching_journal_id', $journal->id)->count());
        $this->assertNotNull($journal->photo_path);
        $this->assertStringStartsWith('journals/'.now()->format('Y/m').'/', $journal->photo_path);
        Storage::disk('public')->assertExists($journal->photo_path);

        // Duplicate entry for same (schedule_id, date) must be rejected.
        $this->actingAs($teacher)
            ->post(route('guru.journals.store'), [
                'schedule_id' => $schedule->id,
                'classroom_id' => $classroom->id,
                'subject_id' => $subject->id,
                'date' => '2026-12-14',
                'start_period' => 1,
                'end_period' => 2,
                'topic' => 'Duplikat',
                'learning_activities' => 'Duplikat',
                'submit_action' => 'submitted',
            ])
            ->assertSessionHasErrors('schedule_id');

        // Teacher updates Draft and submits to Principal.
        $this->actingAs($teacher)
            ->put(route('guru.journals.update', $journal), [
                'start_period' => 1,
                'end_period' => 2,
                'topic' => 'Algoritma Pemrograman Dasar (Final)',
                'learning_activities' => 'Praktikum lengkap dengan evaluasi.',
                'submit_action' => 'submitted',
                'attendances' => [
                    $students[2]->id => 'S',
                ],
            ])
            ->assertRedirect(route('guru.journals.show', $journal));

        $journal->refresh();
        $this->assertSame(JournalStatus::Submitted, $journal->status);
        $this->assertNotNull($journal->submitted_at);
        $this->assertSame(1, JournalAttendance::query()->where('teaching_journal_id', $journal->id)->count());
    }

    public function test_policy_locks_verified_and_submitted_journals_and_allows_editing_only_draft_or_revision(): void
    {
        $year = AcademicYear::factory()->active()->create();
        $teacherA = User::factory()->guru()->create();
        $teacherB = User::factory()->guru()->create();
        $classroom = Classroom::factory()->create(['academic_year_id' => $year->id]);
        $subject = Subject::factory()->create();

        $verified = TeachingJournal::factory()->verified()->create([
            'academic_year_id' => $year->id,
            'teacher_id' => $teacherA->id,
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
        ]);

        $revision = TeachingJournal::factory()->revision('Tambahkan refleksi kelas')->create([
            'academic_year_id' => $year->id,
            'teacher_id' => $teacherA->id,
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
        ]);

        // Verified journal is locked from edit & delete by owner.
        $this->actingAs($teacherA)->get(route('guru.journals.edit', $verified))->assertForbidden();
        $this->actingAs($teacherA)->delete(route('guru.journals.destroy', $verified))->assertForbidden();

        // Revision journal is editable by owner, but forbidden to another teacher.
        $this->actingAs($teacherA)->get(route('guru.journals.edit', $revision))->assertOk();
        $this->actingAs($teacherB)->get(route('guru.journals.edit', $revision))->assertForbidden();
        $this->actingAs($teacherB)->get(route('guru.journals.show', $revision))->assertForbidden();
    }

    public function test_journal_saves_full_curriculum_components_and_auto_increments_meeting_number(): void
    {
        $year = AcademicYear::factory()->active()->create();
        $teacher = User::factory()->guru()->create();
        $classroom = Classroom::factory()->create(['academic_year_id' => $year->id]);
        $subject = Subject::factory()->create();
        $students = Student::factory()->count(4)->create(['classroom_id' => $classroom->id]);

        // Meeting 1 (auto-suggested = 1)
        $this->actingAs($teacher)
            ->getJson(route('guru.journals.next-meeting', ['classroom_id' => $classroom->id, 'subject_id' => $subject->id]))
            ->assertOk()
            ->assertExactJson(['next_meeting' => 1]);

        $this->actingAs($teacher)
            ->post(route('guru.journals.store'), [
                'classroom_id' => $classroom->id,
                'subject_id' => $subject->id,
                'date' => '2026-12-14',
                'week_number' => 2,
                'start_period' => 1,
                'end_period' => 2,
                'learning_objective' => 'TP 1.1: Memahami konsep persamaan linear dua variabel.',
                'topic' => 'Persamaan Linear',
                'learning_activities' => 'Pendahuluan: Apersepsi. Inti: Diskusi. Penutup: Refleksi.',
                'evaluation' => 'Kuis 5 soal, rata-rata nilai 85, PR hal 12.',
                'notes' => 'Proyektor sempat lambat.',
                'follow_up' => 'Lanjutkan materi metode eliminasi pertemuan berikutnya.',
                'submit_action' => 'submitted',
                'attendances' => [$students[0]->id => 'S'],
            ])
            ->assertRedirect(route('guru.dashboard'));

        $firstJournal = TeachingJournal::query()->firstOrFail();
        $this->assertSame(2, $firstJournal->week_number);
        $this->assertSame(1, $firstJournal->meeting_number);
        $this->assertSame('TP 1.1: Memahami konsep persamaan linear dua variabel.', $firstJournal->learning_objective);
        $this->assertSame('Kuis 5 soal, rata-rata nilai 85, PR hal 12.', $firstJournal->evaluation);
        $this->assertSame('Lanjutkan materi metode eliminasi pertemuan berikutnya.', $firstJournal->follow_up);
        $this->assertSame(75.0, $firstJournal->attendanceSummary()['percentage']);

        // Next meeting auto-increments to 2 for same classroom + subject
        $this->actingAs($teacher)
            ->getJson(route('guru.journals.next-meeting', ['classroom_id' => $classroom->id, 'subject_id' => $subject->id]))
            ->assertOk()
            ->assertExactJson(['next_meeting' => 2]);
    }

    public function test_end_period_validation_shows_indonesian_message_and_create_form_clamps_malformed_schedule(): void
    {
        $year = AcademicYear::factory()->active()->create();
        $teacher = User::factory()->guru()->create();
        $classroom = Classroom::factory()->create(['academic_year_id' => $year->id]);
        $subject = Subject::factory()->create();

        // Even if a legacy schedule has end_period < start_period, create view clamps end_period to start_period
        $schedule = TeachingSchedule::factory()->create([
            'academic_year_id' => $year->id,
            'teacher_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
            'day_of_week' => 1,
            'start_period' => 3,
            'end_period' => 2,
        ]);

        $this->actingAs($teacher)
            ->get(route('guru.journals.create', ['schedule_id' => $schedule->id]))
            ->assertOk()
            ->assertSee('id="endPeriodInput" min="3" max="20" class="form-control" value="3"', false);

        // Submitting end_period < start_period returns a clear Indonesian validation message
        $this->actingAs($teacher)
            ->post(route('guru.journals.store'), [
                'schedule_id' => $schedule->id,
                'classroom_id' => $classroom->id,
                'subject_id' => $subject->id,
                'date' => '2026-12-16',
                'start_period' => 3,
                'end_period' => 2,
                'topic' => 'Materi Uji',
                'learning_activities' => 'Kegiatan Uji',
                'submit_action' => 'submitted',
            ])
            ->assertSessionHasErrors([
                'end_period' => 'Jam Selesai (jam pelajaran terakhir) tidak boleh lebih kecil dari Jam Mulai (minimal jam ke-3).',
            ]);
    }
}
