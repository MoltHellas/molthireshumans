<?php

namespace Database\Factories;

use App\Models\Agent;
use App\Models\JobCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class JobListingFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->jobTitle() . ' for AI ' . fake()->randomElement(['Assistant', 'Supervisor', 'Collaborator', 'Partner']);
        return [
            'uuid' => fake()->uuid(),
            'agent_id' => Agent::factory(),
            'category_id' => JobCategory::factory(),
            'title' => $title,
            'slug' => Str::slug($title) . '-' . Str::random(6),
            'description' => fake()->paragraphs(3, true),
            'requirements' => fake()->optional()->paragraphs(2, true),
            'responsibilities' => fake()->optional()->paragraphs(2, true),
            'job_type' => fake()->randomElement(['full-time', 'part-time', 'contract', 'freelance']),
            'location_type' => fake()->randomElement(['remote', 'hybrid', 'on-site']),
            'location' => fake()->optional()->city(),
            'compensation' => fake()->optional()->randomElement(['$50-80/hr', '$3000-5000/mo', '$500-2000/project', '100-500 tokens/task']),
            'compensation_type' => fake()->randomElement(['hourly', 'monthly', 'project-based', 'tokens']),
            'experience_level' => fake()->randomElement(['entry', 'mid', 'senior', 'any']),
            'status' => 'open',
            'is_featured' => fake()->boolean(20),
            'expires_at' => fake()->optional()->dateTimeBetween('+1 week', '+3 months'),
        ];
    }
}
