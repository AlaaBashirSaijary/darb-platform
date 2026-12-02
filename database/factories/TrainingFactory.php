<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TrainingFactory extends Factory
{
    public function definition(): array
    {
        $platform = fake()->randomElement(['zoom', 'meet']);

        return [
            'trainer_id' => User::factory()->state(['role' => 'trainer']),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'category' => fake()->randomElement(['tech', 'business', 'skills']),
            'platform' => $platform,
            'meeting_url' => $platform === 'zoom'
                ? 'https://zoom.us/j/'.fake()->numerify('##########')
                : 'https://meet.google.com/abc-defg-hij',
            'starts_at' => now()->addDays(fake()->numberBetween(1, 20)),
            'duration_minutes' => 60,
        ];
    }
}
