<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Classroom>
 */
class ClassroomFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $grade = fake()->randomElement(['X', 'XI', 'XII']);

        return [
            'academic_year_id' => AcademicYear::factory(),
            'name' => $grade.'-RPL-'.fake()->unique()->numberBetween(1, 99),
            'grade_level' => $grade,
            'homeroom_teacher_id' => User::factory()->guru(),
        ];
    }
}
