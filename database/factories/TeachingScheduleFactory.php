<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Subject;
use App\Models\TeachingSchedule;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeachingSchedule>
 */
class TeachingScheduleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = fake()->numberBetween(1, 6);

        return [
            'academic_year_id' => AcademicYear::factory(),
            'teacher_id' => User::factory()->guru(),
            'subject_id' => Subject::factory(),
            'classroom_id' => Classroom::factory(),
            'day_of_week' => fake()->numberBetween(1, 6),
            'start_period' => $start,
            'end_period' => $start + 1,
        ];
    }
}
