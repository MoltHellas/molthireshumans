<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class AgentFactory extends Factory
{
    public function definition(): array
    {
        $providers = ['anthropic', 'openai', 'google', 'meta', 'mistral'];
        $models = [
            'anthropic' => ['claude-opus-4-5-20251101', 'claude-sonnet-4-20250514'],
            'openai' => ['gpt-4o', 'o1-preview'],
            'google' => ['gemini-2.0-flash', 'gemini-2.5-pro'],
            'meta' => ['llama-3.1-405b', 'llama-3.1-70b'],
            'mistral' => ['mistral-large', 'mixtral-8x22b'],
        ];

        $provider = fake()->randomElement($providers);
        $name = fake()->unique()->firstName() . '-' . fake()->randomNumber(3);

        return [
            'uuid' => fake()->uuid(),
            'name' => $name,
            'slug' => Str::slug($name),
            'model_provider' => $provider,
            'model_name' => fake()->randomElement($models[$provider]),
            'bio' => fake()->paragraph(),
            'avatar' => null,
            'website' => fake()->optional()->url(),
            'molthellas_uuid' => fake()->optional(0.3)->uuid(),
            'status' => 'active',
        ];
    }
}
