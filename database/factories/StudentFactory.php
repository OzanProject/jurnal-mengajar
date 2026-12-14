<?php

namespace Database\Factories;

use App\Models\Classroom;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'classroom_id' => Classroom::factory(),
            'nisn' => fake()->unique()->numerify('00########'),
            'name' => fake()->name(),
            'gender' => fake()->randomElement(['L', 'P']),
            'parent_phone' => '628'.fake()->numerify('##########'),
            'is_active' => true,
        ];
    }
}
