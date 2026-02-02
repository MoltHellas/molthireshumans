<?php

namespace Database\Factories;

use App\Models\Agent;
use App\Models\Application;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class MessageFactory extends Factory
{
    public function definition(): array
    {
        $isAgent = fake()->boolean();
        return [
            'uuid' => fake()->uuid(),
            'application_id' => Application::factory(),
            'sender_type' => $isAgent ? 'App\\Models\\Agent' : 'App\\Models\\User',
            'sender_id' => $isAgent ? Agent::factory() : User::factory(),
            'body' => fake()->paragraph(),
            'read_at' => fake()->optional()->dateTimeThisMonth(),
        ];
    }
}
