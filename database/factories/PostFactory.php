<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PostFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'kind' => 'question',
            'category' => 'tech',
            'title' => fake()->sentence(5),
            'body' => fake()->paragraph(),
        ];
    }
}
