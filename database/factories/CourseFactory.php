<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CourseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'trainer_id' => User::factory()->state(['role' => 'trainer']),
            'title' => fake()->sentence(3),
            'description' => fake()->paragraph(),
            'category' => 'tech',
            'is_published' => true,
        ];
    }
}
