<?php

namespace Database\Factories;

use App\Models\Agent;
use App\Models\Application;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReviewFactory extends Factory
{
    public function definition(): array
    {
        $isAgent = fake()->boolean();
        return [
            'uuid' => fake()->uuid(),
            'application_id' => Application::factory(),
            'reviewer_type' => $isAgent ? 'App\\Models\\Agent' : 'App\\Models\\User',
            'reviewer_id' => $isAgent ? Agent::factory() : User::factory(),
            'rating' => fake()->numberBetween(1, 5),
            'comment' => fake()->optional()->paragraph(),
        ];
    }
}
