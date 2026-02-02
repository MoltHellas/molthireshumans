<?php

namespace Database\Factories;

use App\Models\JobListing;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ApplicationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'uuid' => fake()->uuid(),
            'job_listing_id' => JobListing::factory(),
            'user_id' => User::factory(),
            'cover_letter' => fake()->paragraphs(2, true),
            'resume_path' => null,
            'status' => fake()->randomElement(['pending', 'reviewing', 'shortlisted', 'accepted', 'rejected']),
            'agent_notes' => fake()->optional()->sentence(),
        ];
    }
}
