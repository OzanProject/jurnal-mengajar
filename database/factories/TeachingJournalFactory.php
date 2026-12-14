<?php

namespace Database\Factories;

use App\Enums\JournalStatus;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Subject;
use App\Models\TeachingJournal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeachingJournal>
 */
class TeachingJournalFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'academic_year_id' => AcademicYear::factory(),
            'schedule_id' => null,
            'teacher_id' => User::factory()->guru(),
            'subject_id' => Subject::factory(),
            'classroom_id' => Classroom::factory(),
            'date' => now()->toDateString(),
            'start_period' => 1,
            'end_period' => 2,
            'topic' => fake()->sentence(5),
            'learning_activities' => fake()->paragraph(2),
            'notes' => null,
            'photo_path' => null,
            'total_students_snapshot' => 30,
            'is_substitute' => false,
            'status' => JournalStatus::Submitted,
            'submitted_at' => now(),
            'principal_note' => null,
            'verified_by' => null,
            'verified_at' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => [
            'status' => JournalStatus::Draft,
            'submitted_at' => null,
        ]);
    }

    public function verified(?User $verifier = null): static
    {
        return $this->state(fn (): array => [
            'status' => JournalStatus::Verified,
            'verified_by' => $verifier?->id ?? User::factory()->kepsek(),
            'verified_at' => now(),
        ]);
    }

    public function revision(string $note = 'Mohon lengkapi uraian kegiatan pembelajaran.'): static
    {
        return $this->state(fn (): array => [
            'status' => JournalStatus::Revision,
            'principal_note' => $note,
            'verified_by' => null,
            'verified_at' => null,
        ]);
    }
}
