<?php

namespace Tests\Feature;

use App\Enums\JournalStatus;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Subject;
use App\Models\TeachingJournal;
use App\Models\TeachingSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrincipalSupervisionTest extends TestCase
{
    use RefreshDatabase;

    public function test_principal_can_view_monitoring_dashboard_and_bulk_verify_submitted_journals(): void
    {
        $year = AcademicYear::factory()->active()->create();
        $kepsek = User::factory()->kepsek()->create();
        $teacher = User::factory()->guru()->create();
        $classroom = Classroom::factory()->create(['academic_year_id' => $year->id]);
        $subject = Subject::factory()->create();

        TeachingSchedule::factory()->create([
            'academic_year_id' => $year->id,
            'teacher_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
            'day_of_week' => now()->dayOfWeekIso <= 6 ? now()->dayOfWeekIso : 1,
        ]);

        $j1 = TeachingJournal::factory()->create([
            'academic_year_id' => $year->id,
            'teacher_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
            'status' => JournalStatus::Submitted,
        ]);
        $j2 = TeachingJournal::factory()->create([
            'academic_year_id' => $year->id,
            'teacher_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
            'status' => JournalStatus::Submitted,
        ]);
        $draft = TeachingJournal::factory()->draft()->create([
            'academic_year_id' => $year->id,
            'teacher_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
        ]);

        $this->actingAs($kepsek)->get(route('kepsek.dashboard'))->assertOk();

        $this->actingAs($kepsek)
            ->post(route('kepsek.supervision.bulk-verify'), [
                'journal_ids' => [$j1->id, $j2->id, $draft->id],
            ])
            ->assertRedirect(route('kepsek.supervision.index'));

        $this->assertSame(JournalStatus::Verified, $j1->fresh()->status);
        $this->assertSame(JournalStatus::Verified, $j2->fresh()->status);
        $this->assertSame($kepsek->id, $j1->fresh()->verified_by);
        // Draft must remain untouched by bulk ACC.
        $this->assertSame(JournalStatus::Draft, $draft->fresh()->status);
    }

    public function test_principal_request_revision_requires_note_and_unlocks_journal_for_teacher(): void
    {
        $year = AcademicYear::factory()->active()->create();
        $kepsek = User::factory()->kepsek()->create();
        $teacher = User::factory()->guru()->create();
        $classroom = Classroom::factory()->create(['academic_year_id' => $year->id]);
        $subject = Subject::factory()->create();

        $journal = TeachingJournal::factory()->create([
            'academic_year_id' => $year->id,
            'teacher_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
            'status' => JournalStatus::Submitted,
        ]);

        // Empty principal_note must fail validation.
        $this->actingAs($kepsek)
            ->post(route('kepsek.supervision.verify', $journal), [
                'action' => 'revision',
                'principal_note' => '',
            ])
            ->assertSessionHasErrors('principal_note');

        // With valid note, journal becomes Revision.
        $this->actingAs($kepsek)
            ->post(route('kepsek.supervision.verify', $journal), [
                'action' => 'revision',
                'principal_note' => 'Mohon lampirkan bukti foto kegiatan praktikum.',
            ])
            ->assertRedirect(route('kepsek.supervision.show', $journal));

        $journal->refresh();
        $this->assertSame(JournalStatus::Revision, $journal->status);
        $this->assertSame('Mohon lampirkan bukti foto kegiatan praktikum.', $journal->principal_note);
    }
}
